<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Foundation\MaintenanceMode;
use Illuminate\Foundation\CacheBasedMaintenanceMode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class OperationalMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/admin/dashboard/maintenance';

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance(MaintenanceMode::class, new CacheBasedMaintenanceMode($this->app['cache'], 'array', 'test_maintenance'));
    }

    public function test_action_requires_local_admin_loopback_and_explicit_confirmation(): void
    {
        $payload = $this->payload('enable_maintenance');
        $this->postJson(self::URL, $payload)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->withSession(['auth_provider' => 'local']);
        $this->postJson(self::URL, $payload)->assertForbidden();
        $this->signInAsAdmin();
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])->postJson(self::URL, $payload)->assertForbidden();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $this->postJson(self::URL, array_replace($payload, ['confirmed' => false]))->assertUnprocessable();
        $this->postJson(self::URL, $this->payload('migrate:fresh'))->assertUnprocessable();
        $this->assertDatabaseCount('operational_audit_events', 0);
    }

    public function test_maintenance_blocks_portal_and_keeps_audited_local_recovery_available(): void
    {
        $admin = $this->signInAsAdmin();
        $enable = $this->payload('enable_maintenance');
        $this->postJson(self::URL, $enable)->assertOk()->assertJsonPath('operation.status', 'succeeded');
        $this->getJson('/')->assertServiceUnavailable();
        $this->getJson('/api/messages/conversations')->assertServiceUnavailable();
        $this->getJson(self::URL)->assertOk()->assertJsonPath('maintenance', 'managed');
        $this->getJson(self::URL.'/'.$enable['reference'])->assertOk()->assertJsonPath('operation.actor_user_id', $admin->id);
        $this->postJson(self::URL, $enable)->assertOk()->assertJsonPath('operation.status', 'succeeded');
        $this->assertDatabaseCount('operational_audit_events', 1);
        $this->postJson(self::URL, array_replace($enable, ['action' => 'disable_maintenance']))->assertConflict();
        $this->postJson(self::URL, $this->payload('disable_local_login'))->assertConflict();
        $this->postJson(self::URL, $this->payload('disable_maintenance'))->assertOk();
        $this->getJson('/')->assertOk();
        $this->assertDatabaseHas('operational_audit_events', ['action' => 'disable_maintenance', 'status' => 'succeeded']);
    }

    public function test_disabling_login_blocks_new_logins_and_cli_can_restore_access(): void
    {
        $this->signInAsAdmin();
        $this->postJson(self::URL, $this->payload('disable_local_login'))->assertOk();
        $this->getJson(self::URL)->assertOk()->assertJsonPath('local_login_enabled', false);
        $login = ['username' => 'ops-admin', 'password' => 'fixture-password'];
        $this->postJson('/api/auth/local/login', $login)->assertServiceUnavailable();
        $this->postJson(self::URL, $this->payload('enable_maintenance'))->assertConflict();
        $this->artisan('creative:recover-operations', ['target' => 'local-login'])->assertSuccessful();
        $this->postJson('/api/auth/local/login', $login)->assertOk();
        $this->assertDatabaseHas('operational_audit_events', ['action' => 'enable_local_login', 'actor_user_id' => null, 'source' => 'cli']);
    }

    public function test_cleanup_deletes_only_expired_reset_tokens_and_reports_count(): void
    {
        $this->signInAsAdmin();
        DB::table('password_reset_tokens')->insert([
            ['email' => 'expired@example.test', 'token' => 'expired-fixture', 'created_at' => now()->subMinutes(61)],
            ['email' => 'fresh@example.test', 'token' => 'fresh-fixture', 'created_at' => now()->subMinutes(10)],
        ]);
        $this->postJson(self::URL, $this->payload('cleanup_reset_tokens'))->assertOk()
            ->assertJsonPath('operation.affected_count', 1)->assertDontSee('expired-fixture');
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'expired@example.test']);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'fresh@example.test']);
    }

    public function test_external_maintenance_does_not_get_a_dashboard_bypass_or_cli_override(): void
    {
        $this->signInAsAdmin();
        $this->app->maintenanceMode()->activate(['status' => 503]);
        $this->getJson(self::URL)->assertServiceUnavailable();
        $this->postJson(self::URL, $this->payload('disable_maintenance'))->assertServiceUnavailable();
        $this->artisan('creative:recover-operations', ['target' => 'maintenance'])->assertFailed();
        $this->assertTrue($this->app->isDownForMaintenance());
        $this->assertDatabaseHas('operational_audit_events', ['status' => 'blocked', 'result_code' => 'external_maintenance']);
    }

    public function test_conflicting_action_does_not_execute_while_lock_is_held(): void
    {
        $this->signInAsAdmin();
        $lock = Cache::lock('creative:operational-action', 60);
        $this->assertTrue($lock->get());
        try {
            $this->postJson(self::URL, $this->payload('enable_maintenance'))->assertConflict();
            $this->assertFalse($this->app->isDownForMaintenance());
            $this->assertDatabaseCount('operational_audit_events', 0);
        } finally {
            $lock->release();
        }
    }

    private function signInAsAdmin(): User
    {
        $admin = User::factory()->create();
        DB::table('user_roles')->insert(['user_id' => $admin->id, 'role_id' => DB::table('roles')->where('code', 'admin')->value('id'), 'assigned_at' => now()]);
        DB::table('auth_identities')->insert(['user_id' => $admin->id, 'provider' => 'local', 'provider_subject' => 'ops-admin',
            'username' => 'ops-admin', 'password_hash' => Hash::make('fixture-password')]);
        $this->actingAs($admin)->withSession(['auth_provider' => 'local', 'device_session_token' => null]);

        return $admin;
    }

    private function payload(string $action): array
    {
        return ['action' => $action, 'confirmed' => true, 'reference' => (string) Str::uuid()];
    }
}
