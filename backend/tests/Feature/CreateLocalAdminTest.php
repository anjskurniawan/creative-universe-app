<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateLocalAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_stores_a_local_identity_and_admin_role_without_a_plaintext_password(): void
    {
        $password = 'a1b2c3';

        $this->artisan('account:create-local-admin')
            ->expectsQuestion('Nama lengkap', 'Admin Uji')
            ->expectsQuestion('Username lokal', 'Admin.Uji')
            ->expectsQuestion('Kata sandi (minimal 6 karakter)', $password)
            ->expectsQuestion('Ulangi kata sandi', $password)
            ->assertSuccessful();

        $identity = DB::table('auth_identities')->first();

        $this->assertSame('admin.uji', $identity->username);
        $this->assertSame('local', $identity->provider);
        $this->assertNotSame($password, $identity->password_hash);
        $this->assertTrue(Hash::check($password, $identity->password_hash));
        $this->assertDatabaseHas('users', ['id' => $identity->user_id, 'email' => null, 'password' => '']);
        $this->assertDatabaseHas('user_roles', [
            'user_id' => $identity->user_id,
            'role_id' => DB::table('roles')->where('code', 'admin')->value('id'),
        ]);

        $this->artisan('account:create-local-admin')
            ->expectsQuestion('Nama lengkap', 'Admin Lain')
            ->expectsQuestion('Username lokal', 'ADMIN.UJI')
            ->assertFailed();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('auth_identities', 1);
        $this->assertDatabaseCount('user_roles', 1);
    }

    public function test_five_character_password_is_rejected(): void
    {
        $this->artisan('account:create-local-admin')
            ->expectsQuestion('Nama lengkap', 'Admin Uji')
            ->expectsQuestion('Username lokal', 'admin.uji')
            ->expectsQuestion('Kata sandi (minimal 6 karakter)', 'a1b2c')
            ->expectsQuestion('Ulangi kata sandi', 'a1b2c')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_password_confirmation_failure_creates_no_account_or_role_assignment(): void
    {
        $this->artisan('account:create-local-admin')
            ->expectsQuestion('Nama lengkap', 'Admin Uji')
            ->expectsQuestion('Username lokal', 'admin.uji')
            ->expectsQuestion('Kata sandi (minimal 6 karakter)', 'a1b2c3')
            ->expectsQuestion('Ulangi kata sandi', 'confirmation-does-not-match')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('auth_identities', 0);
        $this->assertDatabaseCount('user_roles', 0);
    }

    public function test_operator_can_recover_last_admin_and_invalidate_old_credentials(): void
    {
        $this->artisan('account:create-local-admin')
            ->expectsQuestion('Nama lengkap', 'Admin Uji')
            ->expectsQuestion('Username lokal', 'admin.uji')
            ->expectsQuestion('Kata sandi (minimal 6 karakter)', 'old-fixture')
            ->expectsQuestion('Ulangi kata sandi', 'old-fixture')
            ->assertSuccessful();
        $admin = \App\Models\User::query()->sole();
        $admin->createToken('old-device');
        $login = ['username' => 'admin.uji', 'password' => 'old-fixture'];
        $this->postJson('/api/auth/local/login', $login)->assertOk();

        $this->artisan('account:recover-last-local-admin', ['account' => $admin->id + 1])->assertFailed();
        $this->artisan('account:recover-last-local-admin', ['account' => $admin->id])
            ->expectsConfirmation('Pulihkan kata sandi akun #'.$admin->id.' dan cabut sesi serta token lamanya?', 'yes')
            ->expectsQuestion('Kata sandi baru', 'new-fixture')
            ->expectsQuestion('Ulangi kata sandi baru', 'new-fixture')
            ->assertSuccessful();

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertSame(0, DB::table('account_device_sessions')->where('user_id', $admin->id)->whereNull('revoked_at')->count());
        $this->assertDatabaseHas('operational_audit_events', [
            'action' => 'recover_last_local_admin', 'actor_user_id' => null,
            'target_user_id' => $admin->id, 'source' => 'cli', 'status' => 'succeeded',
        ]);
        $this->assertStringNotContainsString('new-fixture', json_encode(DB::table('operational_audit_events')->first()));
        $this->actingAs($admin->fresh())->withSession(['auth_provider' => 'local', 'account_session_version' => 0])
            ->getJson('/api/auth/me')->assertUnauthorized();
        $this->postJson('/api/auth/local/login', $login)->assertUnauthorized();
        $this->postJson('/api/auth/local/login', array_replace($login, ['password' => 'new-fixture']))->assertOk();
    }
}
