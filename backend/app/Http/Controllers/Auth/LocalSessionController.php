<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountDevices;
use App\Services\OperationalActions;
use App\Services\OperationalOverview;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class LocalSessionController extends Controller
{
    public function store(Request $request, OperationalActions $operations): JsonResponse
    {
        if (! $operations->localLoginEnabled()) {
            return response()->json(['message' => 'Login Admin lokal dinonaktifkan. Gunakan prosedur pemulihan operator.'], 503)
                ->header('Cache-Control', 'private, no-store');
        }

        $data = $request->validate([
            'username' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ]);

        $account = $this->adminIdentity()
            ->where('auth_identities.username', Str::lower(trim($data['username'])))
            ->addSelect('auth_identities.password_hash')
            ->first();

        if (
            ! $account || strlen($data['password']) > 72
            || ! Hash::check($data['password'], $account->password_hash)
            || ! Auth::guard('web')->loginUsingId($account->id)
        ) {
            app(AccountDevices::class)->audit($request, 'local', 'failed', $account?->id, 'invalid_credentials');

            return response()->json(['message' => 'Username atau kata sandi tidak valid.'], 401)
                ->header('Cache-Control', 'private, no-store');
        }

        $request->session()->regenerate();
        $request->session()->put('auth_provider', 'local');
        $request->session()->put('account_session_version', (int) $account->session_version);

        app(AccountDevices::class)->register($request);
        app(AccountDevices::class)->audit($request, 'local', 'success', $account->id);

        return $this->profileResponse($account);
    }

    public function show(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $doran = DB::table('auth_identities')->where('user_id', $userId)->where('provider', 'doran')->first(['username']);
        if ($doran && $request->session()->get('auth_provider') !== 'local') {
            $status = DB::table('onboarding_states')->where('user_id', $userId)->value('status') ?? 'incomplete';
            $role = $status === 'completed' ? DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')
                ->where('user_id', $userId)->whereNull('ended_at')->latest('user_roles.id')->value('roles.code') : null;

            return response()->json([
                'id' => $userId, 'name' => $request->user()->name, 'username' => $doran->username,
                'role' => $role, 'onboarding_status' => $status,
                'permissions' => $role === 'user' ? DB::table('user_permissions')->where('user_id', $userId)
                    ->whereNull('ended_at')->pluck('permission') : [],
            ])->header('Cache-Control', 'private, no-store');
        }

        $account = $this->adminIdentity()->where('users.id', $request->user()->id)->first();

        if (! $account) {
            $this->destroy($request);

            return response()->json(['message' => 'Akses Admin lokal tidak tersedia.'], 403)
                ->header('Cache-Control', 'private, no-store');
        }

        return $this->profileResponse($account);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $this->checkDirectoryAccess($request);

        $accounts = DB::table('users')->groupBy('access_status')
            ->selectRaw('access_status, COUNT(*) AS total')->pluck('total', 'access_status');
        $connection = config('queue.default');
        $queue = config('queue.connections.'.$connection, []);
        $driver = $queue['driver'] ?? null;
        $pending = null;
        if ($driver === 'database') {
            try {
                $database = DB::connection($queue['connection'] ?? null);
                if ($database->getSchemaBuilder()->hasTable($queue['table'])) {
                    $pending = $database->table($queue['table'])->whereNull('reserved_at')->count();
                }
            } catch (Throwable) {
                // A queue connection failure must not hide the general dashboard.
            }
        }

        return response()->json([
            'pending_creative_approvals' => DB::table('creative_approval_requests')->where('status', 'pending')->count(),
            'open_support_tickets' => DB::table('support_tickets')->where('status', 'open')->count(),
            'accounts' => [
                'active' => (int) ($accounts['active'] ?? 0),
                'suspended' => (int) ($accounts['suspended'] ?? 0),
                'creative_members' => DB::table('creative_memberships')->whereNull('ended_at')->distinct()->count('user_id'),
            ],
            'services' => [
                'database' => 'reachable',
                'current_session' => 'active',
                'local_admin_login' => app(OperationalActions::class)->localLoginEnabled() ? 'available' : 'disabled',
                'doran' => config('doran.key') && config('doran.subject_field') && parse_url((string) config('doran.url'), PHP_URL_SCHEME) === 'https'
                    ? 'configured_unchecked' : 'not_configured',
                'maintenance' => app()->isDownForMaintenance() ? 'enabled' : 'disabled',
                'queue_driver' => $driver,
                'queue_pending' => $pending,
            ],
            'checked_at' => now()->toIso8601String(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function maintenanceOverview(Request $request, OperationalActions $operations, ?string $reference = null): JsonResponse
    {
        $this->checkMaintenanceAccess($request, $operations);

        if ($reference !== null) {
            $operation = $operations->operation(strtolower($reference));
            abort_if($operation === null, 404);

            return response()->json(['operation' => $operation])->header('Cache-Control', 'private, no-store');
        }

        return response()->json($operations->overview())->header('Cache-Control', 'private, no-store');
    }

    public function runMaintenanceAction(Request $request, OperationalActions $operations): JsonResponse
    {
        $this->checkMaintenanceAccess($request, $operations);
        $data = $request->validate([
            'action' => ['required', Rule::in(array_keys(OperationalActions::ACTIONS))],
            'reference' => ['required', 'uuid'],
            'confirmed' => ['required', 'accepted'],
        ]);
        $reference = strtolower($data['reference']);

        try {
            $result = $operations->run($data['action'], $reference, (int) $request->user()->id, 'dashboard');
        } catch (Throwable) {
            Log::error('Hasil tindakan operasional tidak dapat dipastikan.', ['execution_reference' => $reference]);

            return response()->json(['message' => 'Hasil belum dapat dipastikan. Periksa status dan riwayat sebelum mengulang.',
                'reference' => $reference], 503)->header('Cache-Control', 'private, no-store');
        }

        return response()->json(['message' => $result['message'], 'operation' => $result['operation'] ?? null], $result['http'])
            ->header('Cache-Control', 'private, no-store');
    }

    private function checkMaintenanceAccess(Request $request, OperationalActions $operations): void
    {
        abort_unless($operations->isLocalRequest($request), 403);
        $this->checkDirectoryAccess($request);
    }

    public function operationalOverview(Request $request, OperationalOverview $overview): JsonResponse
    {
        $this->checkDirectoryAccess($request);

        try {
            return response()->json($overview->overview())->header('Cache-Control', 'private, no-store');
        } catch (Throwable) {
            return response()->json(['message' => 'Hasil pemeriksaan tidak dapat dimuat.'], 503);
        }
    }

    public function runOperationalChecks(Request $request, OperationalOverview $overview): JsonResponse
    {
        $this->checkDirectoryAccess($request);

        try {
            $result = $overview->run('manual', (int) $request->user()->id);
        } catch (Throwable) {
            Log::error('Pemeriksaan operasional tidak dapat disimpan.', ['source' => 'manual', 'actor_user_id' => $request->user()->id]);

            return response()->json(['message' => 'Pemeriksaan tidak dapat disimpan. Periksa koneksi dan migrasi database.'], 503);
        }

        if ($result === null) {
            return response()->json(['message' => 'Pemeriksaan lain sedang berlangsung.'], 409);
        }

        return response()->json(['latest' => $result], 201)->header('Cache-Control', 'private, no-store');
    }

    public function broadcastIncidents(Request $request): JsonResponse
    {
        $this->checkDirectoryAccess($request);
        $notifications = DB::table('notification_broadcast_failures')->where('status', 'exhausted')
            ->selectRaw("'notification' AS channel, last_failed_at");
        $conversations = DB::table('conversation_broadcasts')->where('status', 'exhausted')
            ->selectRaw("'conversation' AS channel, last_failed_at");
        $incidents = DB::query()->fromSub($notifications->unionAll($conversations), 'failed_signals')
            ->selectRaw('channel, DATE(last_failed_at) AS incident_date, COUNT(*) AS failed_signals, MAX(last_failed_at) AS last_failed_at')
            ->groupBy('channel')->groupByRaw('DATE(last_failed_at)')
            ->orderByDesc('incident_date')->orderBy('channel')->paginate(25);

        return response()->json($incidents)->header('Cache-Control', 'private, no-store');
    }

    public function dashboardActivity(Request $request): JsonResponse
    {
        $this->checkDirectoryAccess($request);
        $filters = $request->validate([
            'source' => ['nullable', 'in:account,access,onboarding,login,support,notification'],
            'actor_id' => ['nullable', 'integer', 'min:1'],
            'target_id' => ['nullable', 'integer', 'min:1'],
            'outcome' => ['nullable', 'in:success,failed'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from') ? ['after_or_equal:from'] : [])],
        ]);

        $management = DB::table('account_admin_events')->selectRaw(
            "id, 'account' as source, actor_id, user_id as target_id, action, 'success' as outcome, created_at, NULL as ticket_id"
        );
        $access = DB::table('account_access_events')->selectRaw(
            "id, 'access' as source, actor_id, user_id as target_id, new_status as action, 'success' as outcome, created_at, NULL as ticket_id"
        );
        $approval = DB::table('creative_approval_requests')->where('status', 'approved')->whereNotNull('decided_at')->selectRaw(
            "id, 'onboarding' as source, decided_by_user_id as actor_id, user_id as target_id, status as action, 'success' as outcome, decided_at as created_at, NULL as ticket_id"
        );
        $login = DB::table('auth_audit_events')->selectRaw(
            "id, 'login' as source, user_id as actor_id, user_id as target_id, provider as action, outcome, created_at, NULL as ticket_id"
        );
        $support = DB::table('support_ticket_events as support_event')
            ->join('support_tickets as ticket', 'ticket.id', '=', 'support_event.ticket_id')->selectRaw(
                "support_event.id, 'support' as source, support_event.actor_user_id as actor_id, ticket.reporter_user_id as target_id, support_event.new_status as action, 'success' as outcome, support_event.created_at, support_event.ticket_id"
            );
        $broadcasts = DB::table('notification_broadcast_failures')->where('attempts', '>', 0)->selectRaw(
            "id, 'notification' as source, NULL as actor_id, user_id as target_id, status as action, 'failed' as outcome, last_failed_at as created_at, NULL as ticket_id"
        );
        $activity = DB::query()
            ->fromSub($management->unionAll($access)->unionAll($approval)->unionAll($login)->unionAll($support)->unionAll($broadcasts), 'activity');
        foreach (['source', 'actor_id', 'target_id', 'outcome'] as $field) {
            if (isset($filters[$field])) {
                $activity->where($field, in_array($field, ['actor_id', 'target_id'], true) ? (int) $filters[$field] : $filters[$field]);
            }
        }
        if (isset($filters['from'])) {
            $activity->where('created_at', '>=', $filters['from'].' 00:00:00');
        }
        if (isset($filters['to'])) {
            $activity->where('created_at', '<', \Illuminate\Support\Carbon::parse($filters['to'])->addDay()->toDateString().' 00:00:00');
        }

        return response()->json($activity->orderByDesc('created_at')->orderBy('source')->orderByDesc('id')->paginate(25))
            ->header('Cache-Control', 'private, no-store');
    }

    public function accounts(Request $request): JsonResponse
    {
        $this->checkDirectoryAccess($request);

        $activeRole = DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->whereColumn('user_roles.user_id', 'users.id')->whereNull('ended_at')
            ->latest('user_roles.id')->limit(1)->select('roles.name');
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'role' => ['nullable', 'string', 'max:60'],
            'department_id' => ['nullable', 'integer'],
            'access_status' => ['nullable', 'in:active,suspended'],
            'onboarding_status' => ['nullable', 'in:incomplete,pending,completed,rejected'],
        ]);

        $directory = DB::table('users')->leftJoin('departments', 'departments.id', '=', 'users.department_id')
            ->leftJoin('onboarding_states', 'onboarding_states.user_id', '=', 'users.id')
            ->select('users.id', 'users.name', 'users.access_status', 'departments.name as department', 'onboarding_states.status as onboarding_status')
            ->addSelect(['role' => $activeRole])
            ->when($filters['q'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('users.name', 'like', '%'.$search.'%')
                        ->orWhereExists(function ($query) use ($search) {
                            $query->selectRaw('1')->from('auth_identities')->whereColumn('auth_identities.user_id', 'users.id')
                                ->where('auth_identities.username', 'like', '%'.$search.'%');
                        });
                });
            })
            ->when($filters['role'] ?? null, fn ($query, $role) => $query->whereExists(function ($query) use ($role) {
                $query->selectRaw('1')->from('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')
                    ->whereColumn('user_roles.user_id', 'users.id')->whereNull('user_roles.ended_at')->where('roles.code', $role);
            }))
            ->when($filters['department_id'] ?? null, fn ($query, $id) => $query->where('users.department_id', $id))
            ->when($filters['access_status'] ?? null, fn ($query, $status) => $query->where('users.access_status', $status))
            ->when($filters['onboarding_status'] ?? null, fn ($query, $status) => $query->where('onboarding_states.status', $status))
            ->orderBy('users.id')->paginate(25);

        return response()->json($directory)->header('Cache-Control', 'private, no-store');
    }

    public function account(Request $request, int $user): JsonResponse
    {
        $this->checkDirectoryAccess($request);

        $profile = DB::table('users')->leftJoin('departments', 'departments.id', '=', 'users.department_id')
            ->leftJoin('onboarding_states', 'onboarding_states.user_id', '=', 'users.id')
            ->where('users.id', $user)->first([
                'users.id', 'users.name', 'users.email', 'users.whatsapp_number', 'users.created_at', 'users.access_status',
                'departments.name as department', 'onboarding_states.status as onboarding_status',
            ]);
        abort_if(! $profile, 404);
        $profile->identities = DB::table('auth_identities')->where('user_id', $user)->orderBy('id')->get(['provider', 'username']);
        $profile->permissions = DB::table('user_permissions')->where('user_id', $user)->whereNull('ended_at')->pluck('permission');
        $profile->memberships = DB::table('creative_memberships')->where('user_id', $user)->orderByDesc('id')->get(['joined_at', 'ended_at']);
        $profile->roles = DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_id', $user)->whereNull('ended_at')->orderBy('user_roles.id')->pluck('roles.name');

        return response()->json($profile)->header('Cache-Control', 'private, no-store');
    }

    public function updateAccess(Request $request, int $user): JsonResponse
    {
        $actor = (int) $request->user()->id;
        $this->checkDirectoryAccess($request);
        abort_if($user === $actor, 403, 'Admin tidak dapat mengubah status akses akun sendiri.');
        $data = $request->validate([
            'access_status' => ['required', 'in:active,suspended'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $actor, $user, $data): void {
            $accounts = DB::table('users')->whereIn('id', [$actor, $user])->orderBy('id')
                ->lockForUpdate()->get()->keyBy('id');
            $this->checkDirectoryAccess($request);
            abort_unless((int) $accounts[$actor]->session_version === (int) $request->session()->get('account_session_version', 0), 401);
            $target = $accounts->get($user);
            abort_if(! $target, 404);
            if ($target->access_status === $data['access_status']) {
                return;
            }

            DB::table('users')->where('id', $user)->update([
                'access_status' => $data['access_status'],
                'session_version' => $target->session_version + 1,
                'updated_at' => now(),
            ]);
            DB::table('account_access_events')->insert([
                'actor_id' => $actor, 'user_id' => $user, 'previous_status' => $target->access_status,
                'new_status' => $data['access_status'], 'reason' => $data['reason'], 'created_at' => now(),
            ]);
            if ($data['access_status'] === 'suspended') {
                DB::table('personal_access_tokens')->where('tokenable_type', (new User)->getMorphClass())
                    ->where('tokenable_id', $user)->delete();
            }
        }, 3);

        return response()->json(['access_status' => $data['access_status']])
            ->header('Cache-Control', 'private, no-store');
    }

    private function checkDirectoryAccess(Request $request): void
    {
        abort_unless(
            $request->session()->get('auth_provider') === 'local'
                && $this->adminIdentity()->where('users.id', $request->user()->id)->exists(),
            403,
        );
    }

    public function destroy(Request $request): Response
    {
        if ($request->session()->has('device_session_token')) {
            DB::table('account_device_sessions')->where('user_id', $request->user()->id)
                ->where('token_hash', hash('sha256', $request->session()->get('device_session_token')))->update(['revoked_at' => now()]);
        }
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent()->header('Cache-Control', 'private, no-store');
    }

    private function adminIdentity(): Builder
    {
        return DB::table('auth_identities')
            ->join('users', 'users.id', '=', 'auth_identities.user_id')
            ->join('user_roles', 'user_roles.user_id', '=', 'users.id')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('auth_identities.provider', 'local')
            ->whereNotNull('auth_identities.password_hash')
            ->where('users.access_status', 'active')
            ->where('roles.code', 'admin')
            ->whereNull('user_roles.ended_at')
            ->select('users.id', 'users.name', 'auth_identities.username', 'roles.code as role', 'users.session_version');
    }

    private function profileResponse(object $account): JsonResponse
    {
        return response()->json([
            'id' => $account->id,
            'name' => $account->name,
            'username' => $account->username,
            'role' => $account->role,
        ])->header('Cache-Control', 'private, no-store');
    }
}
