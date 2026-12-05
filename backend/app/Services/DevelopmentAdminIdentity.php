<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class DevelopmentAdminIdentity
{
    public const USERNAME_PATTERN = '/\A[a-z][a-z0-9-]{2,39}\z/';

    public function __construct(private PortalDeviceSessions $devices) {}

    public function find(string $username): ?object
    {
        return DB::table('auth_identities')->where('provider', 'local')
            ->where('provider_subject', $this->subject($username))->where('username', $username)->first();
    }

    public function provision(string $username, string $password): bool
    {
        $hash = Hash::make($password);

        return DB::transaction(function () use ($username, $hash) {
            if (DB::table('auth_identities')->where('provider', 'local')
                ->where('username', $username)->exists()) {
                return false;
            }

            $id = DB::table('users')->insertGetId(['name' => $username, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('auth_identities')->insert([
                'user_id' => $id, 'provider' => 'local', 'provider_subject' => $this->subject($username),
                'username' => $username, 'password_hash' => $hash,
            ]);
            DB::table('user_roles')->insert(['user_id' => $id, 'role' => 'admin', 'access_enabled' => true]);

            return true;
        }, 3);
    }

    public function changePassword(int $user, int $device, string $currentPassword, string $newPassword): void
    {
        $identities = DB::table('auth_identities')->where('user_id', $user)->limit(2)->get();
        $identity = $identities->first();
        abort_unless($identities->count() === 1 && $identity->provider === 'local'
            && $identity->provider_subject === $this->subject($identity->username), 403);

        try {
            $valid = Hash::check($currentPassword, $identity->password_hash);
        } catch (RuntimeException) {
            $valid = false;
        }
        if (! $valid) {
            throw ValidationException::withMessages(['current_password' => 'Password rejected.']);
        }

        $hash = Hash::make($newPassword);
        DB::transaction(function () use ($user, $device, $identity, $hash) {
            // Acquire SQLite's writer lock before reading authorization or active devices.
            // The old hash also prevents an overlapping rotation from overwriting a new credential.
            $updated = DB::table('auth_identities')->where('id', $identity->id)
                ->where('user_id', $user)->where('provider', 'local')
                ->where('provider_subject', $identity->provider_subject)->where('username', $identity->username)
                ->where('password_hash', $identity->password_hash)->update(['password_hash' => $hash]);
            abort_unless($updated === 1, 409);
            abort_unless($this->devices->role($user) === 'admin'
                && ! DB::table('auth_identities')->where('user_id', $user)->where('id', '!=', $identity->id)->exists(), 403);
            abort_unless($this->devices->isActive($user, $device), 401);

            $this->devices->revoke($user);
            $this->devices->audit('dev_password_changed', $user);
        }, 3);
    }

    private function subject(string $username): string
    {
        return 'dev-admin:'.$username;
    }
}
