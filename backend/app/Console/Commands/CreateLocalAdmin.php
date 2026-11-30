<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CreateLocalAdmin extends Command
{
    protected $signature = 'account:create-local-admin';

    protected $description = 'Buat akun Admin lokal untuk pengembangan';

    public function handle(): int
    {
        if (! app()->environment('local', 'testing') || ! $this->input->isInteractive()) {
            $this->error('Gunakan perintah ini dari terminal interaktif di lingkungan lokal.');

            return self::FAILURE;
        }

        $adminRoleId = DB::table('roles')->where('code', 'admin')->value('id');
        if ($adminRoleId === null) {
            $this->error('Role Admin belum tersedia. Periksa migrasi proyek.');

            return self::FAILURE;
        }

        $profile = [
            'name' => trim((string) $this->ask('Nama lengkap')),
            'username' => Str::lower(trim((string) $this->ask('Username lokal'))),
        ];
        $validator = Validator::make($profile, [
            'name' => ['required', 'string', 'max:150'],
            'username' => [
                'required', 'string', 'min:3', 'max:150', 'regex:/\A[a-z0-9][a-z0-9._-]*\z/',
                Rule::unique('auth_identities')->where('provider', 'local'),
            ],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $password = $this->secret('Kata sandi (minimal 6 karakter)', false);
        $confirmation = $this->secret('Ulangi kata sandi', false);

        if (! is_string($password) || mb_strlen($password) < 6 || strlen($password) > 72 || $password !== $confirmation) {
            $this->error('Gunakan kata sandi minimal 6 karakter, maksimum 72 byte, dan pastikan kedua entri sama.');

            return self::FAILURE;
        }

        $passwordHash = Hash::make($password);
        unset($password, $confirmation);

        try {
            $userId = DB::transaction(function () use ($profile, $passwordHash, $adminRoleId): int {
                $now = now();
                $userId = DB::table('users')->insertGetId([
                    'name' => $profile['name'],
                    // Kolom bawaan Laravel masih wajib. Kredensial ada di auth_identities.
                    'password' => '',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('auth_identities')->insert([
                    'user_id' => $userId,
                    'provider' => 'local',
                    'provider_subject' => (string) Str::uuid(),
                    'username' => $profile['username'],
                    'password_hash' => $passwordHash,
                ]);

                DB::table('user_roles')->insert([
                    'user_id' => $userId,
                    'role_id' => $adminRoleId,
                    'assigned_at' => $now,
                ]);

                return $userId;
            });
        } catch (UniqueConstraintViolationException) {
            $this->error('Username sudah digunakan. Tidak ada akun baru yang dibuat.');

            return self::FAILURE;
        }

        $this->info("Akun Admin lokal dibuat. ID pengguna: {$userId}.");

        return self::SUCCESS;
    }
}
