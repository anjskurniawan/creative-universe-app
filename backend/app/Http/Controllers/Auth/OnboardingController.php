<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OnboardingController extends Controller
{
    private const REVIEWERS = ['admin', 'manager_creative_production', 'spv_creative_designer'];

    private const CREATIVE_AGENTS = ['creative_designer', 'creative_video', 'content_creator', 'creative_video_analyst'];

    public function show(Request $request): JsonResponse
    {
        $userId = $this->applicantId($request);
        $state = DB::table('onboarding_states')->where('user_id', $userId)->first();
        $latest = DB::table('creative_approval_requests')->where('user_id', $userId)->latest('id')->first(['id', 'status']);

        return response()->json([
            'status' => $state?->status ?? 'incomplete',
            'application' => $latest,
            'prefill' => [
                'username' => DB::table('auth_identities')->where('user_id', $userId)->where('provider', 'doran')->value('username'),
                'email' => $request->session()->get('doran_email'),
            ],
            'departments' => DB::table('departments')->orderBy('name')->get(['id', 'name']),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request): JsonResponse
    {
        $userId = $this->applicantId($request);
        $request->validate(['whatsapp_number' => ['required', 'string', 'max:32']]);
        $request->merge(['whatsapp_number' => preg_replace('/[ ()-]/', '', (string) $request->string('whatsapp_number'))]);
        $number = $request->input('whatsapp_number');
        if (str_starts_with($number, '08')) {
            $request->merge(['whatsapp_number' => '+62'.substr($number, 1)]);
        } elseif (str_starts_with($number, '62')) {
            $request->merge(['whatsapp_number' => '+'.$number]);
        }
        $input = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'department_id' => ['required', 'integer', Rule::exists('departments', 'id')],
            'whatsapp_number' => ['required', 'string', 'regex:/^\+[1-9][0-9]{7,14}$/D'],
        ]);

        $notifyUsers = [];
        $result = DB::transaction(function () use ($userId, $request, $input, &$notifyUsers): array {
            DB::table('users')->where('id', $userId)->lockForUpdate()->first();
            $state = DB::table('onboarding_states')->where('user_id', $userId)->value('status');
            abort_if(in_array($state, ['pending', 'completed'], true), 409, 'Onboarding sudah diajukan atau selesai.');
            abort_if($state === 'rejected' && $request->session()->has('creative_application_id'), 409, 'Masuk kembali sebelum mengajukan ulang.');

            DB::table('users')->where('id', $userId)->update($input);
            $creative = DB::table('departments')->where('id', $input['department_id'])->value('code') === 'creative';
            $status = $creative ? 'pending' : 'completed';
            DB::table('onboarding_states')->updateOrInsert(['user_id' => $userId], [
                'status' => $status, 'submitted_at' => now(), 'completed_at' => $creative ? null : now(),
            ]);
            if (! $creative) {
                $this->assignRole($userId, DB::table('roles')->where('code', 'user')->value('id'), null);

                return ['status' => $status, 'application_id' => null];
            }

            $id = DB::table('creative_approval_requests')->insertGetId([
                'user_id' => $userId, 'pending_user_id' => $userId, 'status' => $status,
                'submitted_name' => $input['name'], 'department_id' => $input['department_id'], 'created_at' => now(),
            ]);

            $notifyUsers = app(\App\Services\NotificationCenter::class)->reviewers((int) $userId);
            app(\App\Services\NotificationCenter::class)->record('onboarding', 'creative.requested', (string) $id, 'creative_approval', (string) $id, 'Permohonan Creative baru', $notifyUsers);
            return ['status' => $status, 'application_id' => $id];
        }, 3);

        app(\App\Services\NotificationCenter::class)->signal($notifyUsers);
        if ($result['application_id'] !== null) {
            $request->session()->put('creative_application_id', $result['application_id']);
        } else {
            $request->session()->regenerate();
        }

        return response()->json($result, 201)->header('Cache-Control', 'private, no-store');
    }

    public function leadershipDashboard(Request $request): JsonResponse
    {
        $role = $this->reviewerRole($request);
        abort_unless(in_array($role, ['manager_creative_production', 'spv_creative_designer'], true), 403);

        return response()->json([
            'role' => $role,
            'pending_creative_approvals' => DB::table('creative_approval_requests')->where('status', 'pending')->count(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function index(Request $request): JsonResponse
    {
        $this->reviewerRole($request);

        return response()->json(DB::table('creative_approval_requests')->where('status', 'pending')
            ->orderBy('id')->paginate(25, ['id', 'submitted_name', 'department_id', 'created_at']))
            ->header('Cache-Control', 'private, no-store');
    }

    public function review(Request $request, int $application): JsonResponse
    {
        $reviewer = $this->reviewerRole($request);
        $entry = DB::table('creative_approval_requests as applications')
            ->join('departments', 'departments.id', '=', 'applications.department_id')
            ->join('users as applicant', 'applicant.id', '=', 'applications.user_id')
            ->leftJoin('roles as assigned_role', 'assigned_role.id', '=', 'applications.assigned_role_id')
            ->where('applications.id', $application)
            ->first(['applications.id', 'submitted_name', 'departments.name as department_name',
                'applicant.whatsapp_number as current_whatsapp_number', 'applications.status', 'applications.created_at', 'applications.decided_at', 'assigned_role.code as role_code', 'assigned_role.name as role_name']);
        abort_if(! $entry, 404);

        $roles = [];
        if ($entry->status === 'pending') {
            $allowed = $reviewer === 'admin' ? [...self::CREATIVE_AGENTS, ...array_slice(self::REVIEWERS, 1)] : self::CREATIVE_AGENTS;
            $counts = DB::table('user_roles')->whereNull('ended_at')->groupBy('role_id')
                ->selectRaw('role_id, COUNT(*) as total');
            $roles = DB::table('roles')->leftJoinSub($counts, 'assignments', 'assignments.role_id', '=', 'roles.id')
                ->whereIn('roles.code', $allowed)->orderBy('roles.name')
                ->get(['roles.code', 'roles.name', 'roles.active_slot_limit', 'assignments.total'])
                ->map(fn ($role) => [
                    'code' => $role->code,
                    'name' => $role->name,
                    'available' => $role->active_slot_limit === null || ($role->total ?? 0) < $role->active_slot_limit,
                ]);
        }

        return response()->json(['application' => $entry, 'roles' => $roles])
            ->header('Cache-Control', 'private, no-store');
    }

    public function decide(Request $request, int $application): JsonResponse
    {
        $this->reviewerRole($request);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'role' => ['required_if:decision,approved', 'prohibited_if:decision,rejected', Rule::in([...self::CREATIVE_AGENTS, ...array_slice(self::REVIEWERS, 1)])],
        ]);

        $notifyUsers = [];
        DB::transaction(function () use ($request, $application, $data, &$notifyUsers): void {
            $actorRole = $this->reviewerRole($request);
            $entry = DB::table('creative_approval_requests')->where('id', $application)->lockForUpdate()->first();
            abort_if(! $entry, 404);
            abort_if($entry->status !== 'pending', 409, 'Permohonan sudah diproses.');
            abort_if((int) $entry->user_id === (int) $request->user()->id, 403);
            $notifyUsers = [(int) $entry->user_id];
            app(\App\Services\NotificationCenter::class)->record('onboarding', 'creative.'.$data['decision'], (string) $application, 'own_onboarding', (string) $entry->user_id, $data['decision'] === 'approved' ? 'Permohonan Creative disetujui' : 'Permohonan Creative ditolak', $notifyUsers);
            if ($data['decision'] === 'rejected') {
                DB::table('onboarding_states')->where('user_id', $entry->user_id)->update([
                    'status' => 'rejected',
                    'completed_at' => null,
                ]);
                DB::table('creative_approval_requests')->where('id', $application)->delete();

                return;
            }

            abort_if($actorRole !== 'admin' && ! in_array($data['role'], self::CREATIVE_AGENTS, true), 403);
            $role = DB::table('roles')->where('code', $data['role'])->lockForUpdate()->first();
            abort_if(! $role, 409, 'Role tidak tersedia.');
            abort_if($role->active_slot_limit !== null && DB::table('user_roles')
                ->where('role_id', $role->id)->whereNull('ended_at')->lockForUpdate()->get(['id'])->count() >= $role->active_slot_limit, 409, 'Slot role sudah terisi.');
            $roleId = $role->id;
            $this->assignRole($entry->user_id, $roleId, $request->user()->id);
            if (! DB::table('creative_memberships')->where('user_id', $entry->user_id)->whereNull('ended_at')->exists()) {
                DB::table('creative_memberships')->insert(['user_id' => $entry->user_id, 'joined_at' => now()]);
            }
            DB::table('creative_approval_requests')->where('id', $application)->update([
                'status' => $data['decision'], 'pending_user_id' => null, 'assigned_role_id' => $roleId,
                'decided_by_user_id' => $request->user()->id, 'decided_at' => now(),
            ]);
            DB::table('onboarding_states')->where('user_id', $entry->user_id)->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);
        }, 3);

        app(\App\Services\NotificationCenter::class)->signal($notifyUsers);
        return response()->json(['status' => $data['decision']])->header('Cache-Control', 'private, no-store');
    }

    private function applicantId(Request $request): int
    {
        abort_if($request->session()->get('auth_provider') === 'local', 403);
        $id = $request->user()->id;
        abort_unless(DB::table('auth_identities')->where('user_id', $id)->where('provider', 'doran')->exists(), 403);

        return $id;
    }

    private function reviewerRole(Request $request): string
    {
        $role = DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_id', $request->user()->id)->whereNull('ended_at')->whereIn('roles.code', self::REVIEWERS)
            ->orderByRaw("CASE WHEN roles.code = 'admin' THEN 0 ELSE 1 END")->value('roles.code');
        abort_unless($role, 403);

        return $role;
    }

    private function assignRole(int $userId, int $roleId, ?int $reviewerId): void
    {
        DB::table('user_roles')->insert([
            'user_id' => $userId, 'role_id' => $roleId,
            'assigned_by_user_id' => $reviewerId, 'assigned_at' => now(),
        ]);
    }
}
