<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AccountManagementController extends Controller
{
    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->session()->get('auth_provider') === 'local' && DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.user_id', $request->user()->id)->whereNull('user_roles.ended_at')
            ->where('roles.code', 'admin')->exists(), 403);
    }

    public function update(Request $request, int $user)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['role', 'permission', 'revoke_sessions', 'reset_password', 'profile', 'username'])],
            'reason' => ['required', 'string', 'max:1000'],
            'role' => ['nullable', 'string', 'max:60'],
            'enabled' => ['nullable', 'boolean'],
            'permission' => ['nullable', Rule::in(['assessment.hrd'])],
            'password' => ['nullable', 'string', 'min:6', 'max:72'],
            'name' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:254'],
            'whatsapp_number' => ['nullable', 'string', 'regex:/^\+[1-9][0-9]{7,14}$/D'],
            'username' => ['nullable', 'string', 'min:3', 'max:150', 'regex:/\A[a-zA-Z0-9][a-zA-Z0-9._-]*\z/'],
        ]);
        if ($data['action'] !== 'role') {
            $this->authorizeAdmin($request);
        }
        $actor = (int) $request->user()->id;
        abort_if($user === $actor && in_array($data['action'], ['role', 'revoke_sessions', 'reset_password'], true), 403, 'Aksi ini tidak tersedia untuk akun Admin sendiri.');

        DB::transaction(function () use ($request, $user, $actor, $data) {
            $account = DB::table('users')->where('id', $user)->lockForUpdate()->first();
            abort_unless($account, 404);
            if ($data['action'] !== 'role') {
                $this->authorizeAdmin($request);
            }
            $now = now();
            $action = $data['action'];
            $hasDoran = DB::table('auth_identities')->where('user_id', $user)->where('provider', 'doran')->exists();
            abort_if($hasDoran && (in_array($action, ['username', 'reset_password'], true)
                || ($action === 'profile' && array_key_exists('email', $data))), 403, 'Username, kata sandi, dan email Doran mengikuti sumber Doran.');
            $changes = [];

            if ($action === 'role') {
                abort_if(! array_key_exists('role', $data), 422, 'Pilih role atau kosongkan untuk mencabut role.');
                $role = $data['role'] ? DB::table('roles')->where('code', $data['role'])->lockForUpdate()->first() : null;
                abort_if($data['role'] && ! $role, 422, 'Role tidak ditemukan.');
                $current = DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')
                    ->where('user_roles.user_id', $user)->whereNull('user_roles.ended_at')->lockForUpdate()->first(['roles.code', 'roles.id']);
                $ranks = [
                    'admin' => 4, 'manager_creative_production' => 3, 'spv_creative_designer' => 2,
                    'creative_designer' => 1, 'creative_video' => 1, 'content_creator' => 1,
                    'creative_video_analyst' => 1, 'user' => 0,
                ];
                $actorRoles = DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')
                    ->where('user_roles.user_id', $actor)->whereNull('user_roles.ended_at')->pluck('roles.code');
                $rank = $actorRoles->map(fn ($code) => $ranks[$code] ?? -1)->max() ?? -1;
                abort_if($rank < 2 || ($rank < 4 && $current && ($ranks[$current->code] ?? 99) >= $rank)
                    || ($rank < 4 && $role && ($ranks[$role->code] ?? 99) >= $rank), 403, 'Role hanya dapat diubah di bawah wewenang Anda.');
                abort_if($role?->code === 'admin' && ! DB::table('auth_identities')->where('user_id', $user)->where('provider', 'local')->exists(), 409, 'Role Admin memerlukan identitas lokal.');
                $creative = DB::table('departments')->where('id', $account->department_id)->value('code') === 'creative';
                abort_if($role && ! in_array($role->code, ['user', 'admin'], true) && (! $creative || DB::table('onboarding_states')->where('user_id', $user)->value('status') !== 'completed'), 409, 'Role Creative memerlukan persetujuan Creative.');
                abort_if($role && $role->code === 'user' && $creative, 409, 'Role User memerlukan divisi non-Creative.');
                if ($current?->code === $role?->code) {
                    return;
                }
                abort_if($role?->active_slot_limit !== null && $role && DB::table('user_roles')->where('role_id', $role->id)
                    ->where('user_id', '!=', $user)->whereNull('ended_at')->lockForUpdate()->get(['id'])->count() >= $role->active_slot_limit, 409, 'Slot role sudah terisi.');
                DB::table('user_roles')->where('user_id', $user)->whereNull('ended_at')->update(['ended_at' => $now]);
                if ($role) {
                    DB::table('user_roles')->insert(['user_id' => $user, 'role_id' => $role->id, 'assigned_by_user_id' => $actor, 'assigned_at' => $now]);
                }
                if ($role?->code !== 'user') {
                    DB::table('user_permissions')->where('user_id', $user)->where('permission', 'assessment.hrd')->whereNull('ended_at')->update(['ended_at' => $now]);
                }
                $changes = ['from' => $current?->code, 'to' => $role?->code];
            } elseif ($action === 'permission') {
                abort_unless(array_key_exists('enabled', $data), 422, 'Pilih status izin.');
                $permission = $data['permission'] ?? 'assessment.hrd';
                $enabled = $data['enabled'];
                $current = DB::table('user_permissions')->where('user_id', $user)->where('permission', $permission)->whereNull('ended_at')->exists();
                if ($enabled === $current) {
                    return;
                }
                if ($enabled) {
                    $isUser = DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')
                        ->where('user_roles.user_id', $user)->whereNull('user_roles.ended_at')->where('roles.code', 'user')->exists();
                    abort_unless($isUser, 409, 'Izin Assessment HRD hanya untuk role User.');
                    DB::table('user_permissions')->insert(['user_id' => $user, 'permission' => $permission, 'granted_by_user_id' => $actor, 'granted_at' => $now]);
                } else {
                    DB::table('user_permissions')->where('user_id', $user)->where('permission', $permission)->whereNull('ended_at')->update(['ended_at' => $now]);
                }
                $changes = ['permission' => $permission, 'enabled' => $enabled];
            } elseif ($action === 'reset_password') {
                abort_if(! isset($data['password']) || strlen($data['password']) > 72, 422, 'Kata sandi harus 6 karakter hingga 72 byte.');
                $identity = DB::table('auth_identities')->where('user_id', $user)->where('provider', 'local')->first();
                abort_unless($identity, 409, 'Akun tidak memiliki identitas lokal.');
                DB::table('auth_identities')->where('id', $identity->id)->update(['password_hash' => Hash::make($data['password'])]);
            } elseif ($action === 'username') {
                abort_if(empty($data['username']), 422, 'Username wajib diisi.');
                $identity = DB::table('auth_identities')->where('user_id', $user)->where('provider', 'local')->first();
                abort_unless($identity, 409, 'Username Doran mengikuti sumber Doran.');
                $username = Str::lower($data['username']);
                abort_if(DB::table('auth_identities')->where('provider', 'local')->where('username', $username)->where('id', '!=', $identity->id)->exists(), 409, 'Username sudah digunakan.');
                if ($identity->username === $username) {
                    return;
                }
                DB::table('auth_identities')->where('id', $identity->id)->update(['username' => $username]);
                $changes = ['from' => $identity->username, 'to' => $username];
            } elseif ($action === 'profile') {
                $values = array_intersect_key($data, array_flip(['name', 'email', 'whatsapp_number']));
                abort_if($values === [], 422, 'Pilih data profil yang diubah.');
                abort_if(array_key_exists('name', $values) && (! is_string($values['name']) || trim($values['name']) === ''), 422, 'Nama wajib diisi.');
                if (isset($values['email'])) {
                    abort_if(DB::table('users')->where('email', $values['email'])->where('id', '!=', $user)->exists(), 409, 'Email sudah digunakan.');
                }
                foreach ($values as $field => $value) {
                    if ($account->{$field} !== $value) {
                        $changes[$field] = ['from' => $account->{$field}, 'to' => $value];
                    }
                }
                if ($changes === []) {
                    return;
                }
                DB::table('users')->where('id', $user)->update($values + ['updated_at' => $now]);
            }

            if (in_array($action, ['revoke_sessions', 'reset_password'], true)) {
                DB::table('users')->where('id', $user)->increment('session_version');
                DB::table('personal_access_tokens')->where('tokenable_type', (new User)->getMorphClass())->where('tokenable_id', $user)->delete();
            }
            DB::table('account_admin_events')->insert([
                'actor_id' => $actor, 'user_id' => $user, 'action' => $action,
                'changes' => $changes === [] ? null : json_encode($changes), 'reason' => $data['reason'], 'created_at' => $now,
            ]);
        }, 3);

        return response()->json(['status' => 'ok'])->header('Cache-Control', 'private, no-store');
    }

    public function roleDirectory(Request $request)
    {
        $roles = DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.user_id', $request->user()->id)->whereNull('user_roles.ended_at')
            ->whereIn('roles.code', ['admin', 'manager_creative_production', 'spv_creative_designer'])->pluck('roles.code');
        abort_if($roles->isEmpty(), 403);
        $rank = $roles->contains('admin') ? 4 : ($roles->contains('manager_creative_production') ? 3 : 2);
        $allowed = ['user', 'creative_designer', 'creative_video', 'content_creator', 'creative_video_analyst'];
        if ($rank >= 3) {
            $allowed[] = 'spv_creative_designer';
        }
        if ($rank >= 4) {
            array_push($allowed, 'manager_creative_production', 'admin');
        }
        $accounts = DB::table('users')->join('user_roles', 'user_roles.user_id', '=', 'users.id')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')->whereNull('user_roles.ended_at')
            ->whereIn('roles.code', $allowed)->where('users.id', '!=', $request->user()->id)
            ->orderBy('users.id')->paginate(25, ['users.id', 'users.name', 'roles.code as role']);

        return response()->json($accounts)->header('Cache-Control', 'private, no-store');
    }

    public function history(Request $request, int $user)
    {
        $this->authorizeAdmin($request);
        abort_unless(DB::table('users')->where('id', $user)->exists(), 404);

        return response()->json([
            'administrative' => DB::table('account_admin_events')->where('user_id', $user)->orderByDesc('id')->paginate(25),
            'access' => DB::table('account_access_events')->where('user_id', $user)->orderByDesc('id')->paginate(25),
        ])->header('Cache-Control', 'private, no-store');
    }
}
