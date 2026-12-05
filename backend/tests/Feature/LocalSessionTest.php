<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LocalSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_admin_can_log_in_read_the_session_and_log_out(): void
    {
        $id = $this->createLocalIdentity();

        $this->get('/api/auth/me')->assertUnauthorized();
        $this->getJson('/api/auth/local/accounts')->assertUnauthorized();
        $this->getJson("/api/auth/local/accounts/{$id}")->assertUnauthorized();

        $profile = ['id' => $id, 'name' => 'Admin Uji', 'username' => 'admin.uji', 'role' => 'admin'];

        $this->postJson('/api/auth/local/login', ['username' => ' ADMIN.UJI ', 'password' => 'uJi678'])
            ->assertOk()->assertExactJson($profile);

        $this->assertAuthenticatedAs(User::findOrFail($id));
        $this->getJson('/api/auth/me')->assertOk()->assertExactJson($profile);
        $this->getJson('/api/auth/local/accounts')->assertOk()->assertJsonPath('data.0.role', 'Admin')->assertJsonMissingPath('data.0.password');
        $this->getJson("/api/auth/local/accounts/{$id}")->assertOk()
            ->assertJsonPath('identities.0.username', 'admin.uji')->assertJsonPath('identities.0.provider', 'local')
            ->assertJsonPath('roles.0', 'Admin')->assertJsonPath('email', null)->assertJsonMissingPath('identities.0.password_hash');
        $this->postJson('/api/auth/logout')->assertNoContent();
        $this->assertGuest();
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_invalid_credentials_and_inactive_admin_roles_are_rejected(): void
    {
        $this->createLocalIdentity();
        $error = ['message' => 'Username atau kata sandi tidak valid.'];

        $this->postJson('/api/auth/local/login', ['username' => 'admin.uji', 'password' => 'keliru'])
            ->assertUnauthorized()->assertExactJson($error);
        $this->postJson('/api/auth/local/login', ['username' => 'tak-ada', 'password' => 'uJi678'])
            ->assertUnauthorized()->assertExactJson($error);

        DB::table('user_roles')->update(['ended_at' => now()]);

        $this->postJson('/api/auth/local/login', ['username' => 'admin.uji', 'password' => 'uJi678'])
            ->assertUnauthorized()->assertExactJson($error);
        $this->assertGuest();
    }

    public function test_session_cannot_continue_after_admin_role_is_revoked(): void
    {
        $this->createLocalIdentity();

        $this->postJson('/api/auth/local/login', ['username' => 'admin.uji', 'password' => 'uJi678'])
            ->assertOk();

        DB::table('user_roles')->update(['ended_at' => now()]);

        $this->getJson('/api/auth/me')->assertForbidden();
        $this->assertGuest();
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_invalid_payload_returns_json_and_failed_requests_are_limited(): void
    {
        $this->post('/api/auth/local/login')->assertUnprocessable()->assertJsonValidationErrors(['username', 'password']);

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->postJson('/api/auth/local/login', ['username' => 'admin.uji', 'password' => 'keliru'])
                ->assertUnauthorized();
        }

        $this->postJson('/api/auth/local/login', ['username' => 'admin.uji', 'password' => 'keliru'])
            ->assertTooManyRequests();
    }

    public function test_admin_can_suspend_and_reactivate_another_account_without_reviving_old_sessions(): void
    {
        $actor = $this->createLocalIdentity();
        $target = $this->createLocalIdentity('admin.target');
        $endpoint = "/api/auth/local/accounts/{$target}/access";
        $suspend = ['access_status' => 'suspended', 'reason' => 'Uji penangguhan'];

        $this->patchJson($endpoint, $suspend)->assertUnauthorized();
        $this->postJson('/api/auth/local/login', ['username' => 'admin.uji', 'password' => 'uJi678'])->assertOk();
        $this->patchJson("/api/auth/local/accounts/{$actor}/access", $suspend)->assertForbidden();
        $this->patchJson($endpoint, ['access_status' => 'suspended'])->assertUnprocessable();
        $this->patchJson($endpoint, $suspend)->assertOk();
        $this->patchJson($endpoint, $suspend)->assertOk();
        $this->assertDatabaseCount('account_access_events', 1);
        $this->assertDatabaseHas('account_access_events', [
            'actor_id' => $actor, 'user_id' => $target, 'previous_status' => 'active',
            'new_status' => 'suspended', 'reason' => 'Uji penangguhan',
        ]);

        $credentials = ['username' => 'admin.target', 'password' => 'uJi678'];
        $this->postJson('/api/auth/local/login', $credentials)->assertUnauthorized();
        $this->actingAs(User::findOrFail($target))->getJson('/api/auth/me')->assertUnauthorized();
        $this->actingAs(User::findOrFail($actor))->withSession(['auth_provider' => 'local'])
            ->patchJson($endpoint, ['access_status' => 'active', 'reason' => 'Uji pengaktifan'])->assertOk();
        $this->assertDatabaseCount('account_access_events', 2);

        $this->actingAs(User::findOrFail($target))->withSession(['account_session_version' => 0])
            ->getJson('/api/auth/me')->assertUnauthorized();
        $this->postJson('/api/auth/local/login', $credentials)->assertOk();
        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('id', $target);
    }

    public function test_portal_login_keeps_local_identity_and_shares_existing_attempt_limit(): void
    {
        $id = $this->createLocalIdentity();
        Http::fake();

        $this->postJson('/api/auth/login', ['username' => ' ADMIN.UJI ', 'password' => 'uJi678'])
            ->assertOk()->assertJsonPath('id', $id);
        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('role', 'admin');
        $this->postJson('/api/auth/logout')->assertNoContent();

        DB::table('users')->where('id', $id)->update(['access_status' => 'suspended']);
        $credentials = ['username' => 'admin.uji', 'password' => 'keliru'];

        $this->postJson('/api/auth/login', $credentials)->assertUnauthorized();
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->postJson('/api/auth/local/login', $credentials)->assertUnauthorized();
        }
        $this->postJson('/api/auth/login', $credentials)->assertTooManyRequests();
        $this->assertGuest();
        Http::assertNothingSent();
    }

    private function createLocalIdentity(string $username = 'admin.uji'): int
    {
        $id = DB::table('users')->insertGetId(['name' => 'Admin Uji', 'password' => '']);

        DB::table('auth_identities')->insert([
            'user_id' => $id,
            'provider' => 'local',
            'provider_subject' => $username,
            'username' => $username,
            'password_hash' => Hash::make('uJi678'),
        ]);

        DB::table('user_roles')->insert([
            'user_id' => $id,
            'role_id' => DB::table('roles')->where('code', 'admin')->value('id'),
            'assigned_at' => now(),
        ]);

        return $id;
    }
}
