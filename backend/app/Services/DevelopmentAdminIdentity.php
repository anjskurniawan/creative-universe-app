<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DevelopmentAdminIdentity
{
    public const USERNAME_PATTERN = '/\A[a-z][a-z0-9-]{2,39}\z/';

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

    private function subject(string $username): string
    {
        return 'dev-admin:'.$username;
    }
}
