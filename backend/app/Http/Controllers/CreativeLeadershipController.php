<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreativeLeadershipController extends Controller
{
    private const MANAGER = 'manager_creative_production';
    private const SUPERVISOR = 'spv_creative_designer';
    private const DESIGNER = 'creative_designer';

    private const AGENTS = [
        self::DESIGNER,
        'creative_video',
        'content_creator',
        'creative_video_analyst',
    ];

    public function dashboard(Request $request): JsonResponse
    {
        $role = $this->role($request);
        $support = $this->readSummary(function () {
            $rows = DB::table('support_tickets')->selectRaw("status, COUNT(*) AS total,
                SUM(CASE WHEN transfer_requested_at IS NOT NULL THEN 1 ELSE 0 END) AS transfers,
                SUM(CASE WHEN reopened_at IS NOT NULL AND status IN ('in_progress', 'waiting_for_information') THEN 1 ELSE 0 END) AS reopened")
                ->groupBy('status')->get();
            return [
                'counts' => $rows->pluck('total', 'status'),
                'transfer_requested' => (int) $rows->sum('transfers'),
                'reopened' => (int) $rows->sum('reopened'),
            ];
        });
        $tickets = [];
        foreach (['open', 'in_progress', 'waiting_for_information', 'resolved'] as $status) {
            $tickets[$status] = $support === null ? null : (int) $support['counts']->get($status, 0);
        }

        return $this->response([
            'role' => $role,
            'pending_creative_approvals' => $this->readSummary(
                fn () => DB::table('creative_approval_requests')->where('status', 'pending')->count(),
            ),
            'open_support_tickets' => $tickets['open'],
            'support_tickets' => $tickets,
            'support_attention' => [
                'transfer_requested' => $support['transfer_requested'] ?? null,
                'reopened' => $support['reopened'] ?? null,
            ],
            'active_creative_agents' => $this->readSummary(fn () => $this->membersInScope($role)->count()),
            'work_activity' => ['status' => 'unavailable', 'sources' => $this->workSources($role)],
        ]);
    }

    private function readSummary(callable $read): mixed
    {
        try {
            return $read();
        } catch (QueryException $failure) {
            report($failure);
            return null;
        }
    }

    public function members(Request $request): JsonResponse
    {
        $role = $this->role($request);
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $members = $this->membersInScope($role);
        if (($data['search'] ?? '') !== '') {
            $search = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $data['search']);
            $members->whereRaw("users.name LIKE ? ESCAPE '!'", ['%'.$search.'%']);
        }

        return $this->response($members->orderBy('users.name')->orderBy('users.id')->paginate(25, [
            'users.id', 'users.name', 'active_roles.code as role',
        ]));
    }

    public function memberHistory(Request $request, int $member): JsonResponse
    {
        $role = $this->role($request);
        [$month, $start, $end] = $this->period($request);
        $profile = $this->membersInScope($role)->where('users.id', $member)
            ->first(['users.id', 'users.name', 'active_roles.code as role']);
        abort_unless($profile, 404);

        $membership = DB::table('creative_memberships')->where('user_id', $member)
            ->where('joined_at', '<', $end)
            ->where(fn (Builder $query) => $query->whereNull('ended_at')->orWhere('ended_at', '>', $start))
            ->orderByDesc('joined_at')->orderByDesc('id')->paginate(25, ['joined_at', 'ended_at']);

        return $this->response([
            'member' => $profile,
            'month' => $month,
            'memberships' => $membership,
            'work_activity' => ['status' => 'unavailable', 'sources' => $this->workSources($role)],
        ]);
    }

    public function assessment(Request $request): JsonResponse
    {
        $role = $this->role($request);
        [$month, $start, $end] = $this->period($request);
        $candidates = $this->membersInScope($role, forAssessment: true)
            ->whereExists(fn (Builder $query) => $query->selectRaw('1')->from('creative_memberships as period_memberships')
                ->whereColumn('period_memberships.user_id', 'users.id')->where('period_memberships.joined_at', '<', $end)
                ->where(fn (Builder $overlap) => $overlap->whereNull('period_memberships.ended_at')
                    ->orWhere('period_memberships.ended_at', '>', $start)))
            ->orderBy('users.name')->orderBy('users.id')->paginate(25, [
                'users.id', 'users.name', 'active_roles.code as role',
            ]);

        return $this->response([
            'month' => $month,
            'status' => 'unavailable',
            'candidate_scope' => 'current_members_only',
            'candidates' => $candidates,
        ]);
    }

    private function role(Request $request): string
    {
        $roles = DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.user_id', $request->user()->id)->whereNull('user_roles.ended_at')
            ->whereIn('roles.code', ['admin', self::MANAGER, self::SUPERVISOR])->pluck('roles.code');
        abort_if($roles->contains('admin'), 403);
        if ($roles->contains(self::MANAGER)) {
            return self::MANAGER;
        }
        abort_unless($roles->contains(self::SUPERVISOR), 403);

        return self::SUPERVISOR;
    }

    private function membersInScope(string $role, bool $forAssessment = false): Builder
    {
        $allowed = $role === self::SUPERVISOR ? [self::DESIGNER] : self::AGENTS;
        if ($forAssessment && $role === self::MANAGER) {
            $allowed[] = self::SUPERVISOR;
        }
        $currentRoles = DB::table('user_roles')->whereNull('ended_at')
            ->selectRaw('user_id, MAX(id) as assignment_id')->groupBy('user_id');

        return DB::table('users')->join('departments', 'departments.id', '=', 'users.department_id')
            ->joinSub($currentRoles, 'current_roles', 'current_roles.user_id', '=', 'users.id')
            ->join('user_roles as assignment', 'assignment.id', '=', 'current_roles.assignment_id')
            ->join('roles as active_roles', 'active_roles.id', '=', 'assignment.role_id')
            ->where('departments.code', 'creative')->where('users.access_status', 'active')
            ->whereIn('active_roles.code', $allowed)
            ->whereExists(fn (Builder $query) => $query->selectRaw('1')->from('creative_memberships')
                ->whereColumn('creative_memberships.user_id', 'users.id')
                ->where('creative_memberships.joined_at', '<=', now())->whereNull('creative_memberships.ended_at'));
    }

    private function period(Request $request): array
    {
        $data = $request->validate(['month' => ['sometimes', 'date_format:Y-m']]);
        $current = CarbonImmutable::now()->format('Y-m');
        $month = $data['month'] ?? $current;
        if ($month > $current) {
            throw ValidationException::withMessages(['month' => 'Periode tidak boleh melebihi bulan berjalan.']);
        }
        $start = CarbonImmutable::createFromFormat('!Y-m', $month);

        return [$month, $start, $start->addMonth()];
    }

    private function workSources(string $role): array
    {
        $sources = ['odcs_design' => 'ODCS Design'];
        if ($role === self::MANAGER) {
            $sources += [
                'odcs_video_photo' => 'ODCS Produksi Video dan Foto',
                'retail_store' => 'Retail Store',
                'creative_space' => 'Creative Space',
            ];
        }

        $rows = [];
        foreach ($sources as $code => $name) {
            $rows[] = ['code' => $code, 'name' => $name, 'status' => 'unavailable', 'metrics' => null];
        }

        return $rows;
    }

    private function response(array|object $data): JsonResponse
    {
        return response()->json($data)->header('Cache-Control', 'private, no-store');
    }
}
