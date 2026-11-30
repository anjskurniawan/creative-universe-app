<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DepartmentChangeController extends Controller
{
    public function index()
    {
        return response()->json(DB::table('departments')->orderBy('name')->get(['id', 'name']))
            ->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, ?int $user = null)
    {
        $actor = $request->user()->id;
        $target = $user ?? $actor;
        if ($user !== null) {
            $admin = DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')
                ->where('user_roles.user_id', $actor)->whereNull('ended_at')->where('roles.code', 'admin')->exists();
            abort_unless($admin && $request->session()->get('auth_provider') === 'local', 403);
        } else {
            abort_unless($request->session()->get('auth_provider') === 'doran', 403);
        }
        $data = $request->validate([
            'department_id' => ['required', 'integer', Rule::exists('departments', 'id')],
            'reason' => [$user === null ? 'prohibited' : 'required', 'string', 'max:1000'],
        ]);

        $notifyUsers = [];
        $result = DB::transaction(function () use ($target, $actor, $data, &$notifyUsers) {
            $account = DB::table('users')->where('id', $target)->lockForUpdate()->first();
            abort_unless($account, 404);
            abort_unless(DB::table('auth_identities')->where('user_id', $target)->where('provider', 'doran')->exists(), 403);
            abort_if((int) $account->department_id === (int) $data['department_id'], 409, 'Divisi sudah sesuai.');
            abort_if(DB::table('creative_approval_requests')->where('pending_user_id', $target)->exists(), 409, 'Permohonan Creative masih menunggu.');
            abort_unless($account->name && $account->whatsapp_number, 422, 'Lengkapi nama dan WhatsApp sebelum berpindah divisi.');
            $department = DB::table('departments')->where('id', $data['department_id'])->first();
            $creative = $department->code === 'creative';
            $now = now();
            $endedRoles = DB::table('user_roles')->where('user_id', $target)->whereNull('ended_at')->update(['ended_at' => $now]);
            if (! $creative) {
                DB::table('creative_memberships')->where('user_id', $target)->whereNull('ended_at')->update(['ended_at' => $now]);
            }
            $endedPermissions = DB::table('user_permissions')->where('user_id', $target)->whereNull('ended_at')->update(['ended_at' => $now]);
            DB::table('users')->where('id', $target)->update(['department_id' => $department->id, 'updated_at' => $now]);
            DB::table('onboarding_states')->updateOrInsert(['user_id' => $target], [
                'status' => $creative ? 'pending' : 'completed', 'submitted_at' => $now, 'completed_at' => $creative ? null : $now,
            ]);
            if ($creative) {
                $id = DB::table('creative_approval_requests')->insertGetId([
                    'user_id' => $target, 'pending_user_id' => $target, 'department_id' => $department->id,
                    'submitted_name' => $account->name, 'status' => 'pending', 'created_at' => $now,
                ]);
            } else {
                $id = null;
                DB::table('user_roles')->insert([
                    'user_id' => $target, 'role_id' => DB::table('roles')->where('code', 'user')->value('id'),
                    'assigned_by_user_id' => $actor, 'assigned_at' => $now,
                ]);
            }

            if (isset($data['reason'])) {
                DB::table('account_admin_events')->insert([
                    'actor_id' => $actor, 'user_id' => $target, 'action' => 'department',
                    'reason' => $data['reason'], 'created_at' => $now,
                    'changes' => json_encode([
                        'department_id' => ['from' => $account->department_id, 'to' => $department->id],
                        'ended_roles' => $endedRoles, 'ended_permissions' => $endedPermissions,
                        'onboarding_status' => $creative ? 'pending' : 'completed',
                        'creative_application_id' => $id,
                    ], JSON_THROW_ON_ERROR),
                ]);
            }

            if ($id) {
                $notifyUsers = app(\App\Services\NotificationCenter::class)->reviewers((int) $target);
                app(\App\Services\NotificationCenter::class)->record('onboarding', 'creative.requested', (string) $id, 'creative_approval', (string) $id, 'Permohonan Creative baru', $notifyUsers);
            }
            return ['status' => $creative ? 'pending' : 'completed', 'application_id' => $id];
        }, 3);

        app(\App\Services\NotificationCenter::class)->signal($notifyUsers);
        if ($target === $actor) {
            $request->session()->forget('onboarding_revision');
            if ($result['application_id']) {
                $request->session()->put('creative_application_id', $result['application_id']);
            }
        }

        return response()->json($result)->header('Cache-Control', 'private, no-store');
    }
}
