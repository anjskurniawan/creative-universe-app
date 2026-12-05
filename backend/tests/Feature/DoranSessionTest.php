<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DoranSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_identity_reuses_account_after_username_change(): void
    {
        $this->configureDoran();
        Http::fake(['https://doran.example.test/*' => fn ($request) => Http::response([
            'status' => true, 'username' => strtoupper($request['username']), 'email' => 'fixture@example.test',
            'data' => ['employee_id' => 'E-13', 'role' => 'admin'],
        ])]);

        $first = $this->postJson('/api/auth/doran/login', ['username' => 'awal', 'password' => 'fixture-password'])
            ->assertOk()->assertJsonPath('onboarding_status', 'incomplete')->assertJsonPath('role', null);
        $this->getJson('/api/auth/onboarding')->assertOk()->assertJsonPath('prefill.username', 'AWAL')->assertJsonPath('prefill.email', 'fixture@example.test');
        $this->postJson('/api/auth/logout')->assertNoContent();
        $this->postJson('/api/auth/doran/login', ['username' => 'baru', 'password' => 'fixture-password'])
            ->assertOk()->assertJsonPath('id', $first->json('id'))->assertJsonPath('username', 'BARU');
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['id' => $first->json('id'), 'email' => 'fixture@example.test']);
        $this->assertDatabaseHas('auth_identities', ['provider_subject' => 'E-13', 'password_hash' => null]);
        $this->assertDatabaseCount('user_roles', 0);
    }

    public function test_missing_configuration_and_missing_identity_do_not_create_accounts(): void
    {
        $this->configureDoran();
        config(['doran.subject_field' => null]);
        Http::fake(['https://doran.example.test/*' => Http::response(['status' => true])]);
        $payload = ['username' => 'pemohon', 'password' => 'fixture-password'];

        $this->postJson('/api/auth/doran/login', $payload)->assertServiceUnavailable();
        Http::assertNothingSent();
        config(['doran.subject_field' => 'data.employee_id']);
        $this->postJson('/api/auth/doran/login', $payload)->assertStatus(502);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_existing_email_on_another_account_does_not_block_login_or_link_accounts(): void
    {
        $this->configureDoran();
        $other = User::factory()->create(['email' => 'fixture@example.test']);
        Http::fake(['https://doran.example.test/*' => Http::response([
            'status' => true, 'username' => 'pemohon', 'email' => 'fixture@example.test',
            'data' => ['employee_id' => 'E-24'],
        ])]);

        $login = $this->postJson('/api/auth/doran/login', ['username' => 'pemohon', 'password' => 'fixture-password'])->assertOk();
        $this->assertNotSame($other->id, $login->json('id'));
        $this->assertDatabaseHas('users', ['id' => $login->json('id'), 'email' => null]);
        $this->assertDatabaseHas('users', ['id' => $other->id, 'email' => 'fixture@example.test']);
    }

    public function test_provider_http_failure_records_only_safe_reason_code(): void
    {
        $this->configureDoran();
        Http::fake(['https://doran.example.test/*' => Http::response(['detail' => 'private upstream fixture'], 503)]);
        $this->postJson('/api/auth/doran/login', ['username' => 'fixture', 'password' => 'fixture-password'])
            ->assertServiceUnavailable()->assertDontSee('private upstream fixture')->assertDontSee('fixture-password');
        $this->assertDatabaseHas('auth_audit_events', [
            'user_id' => null, 'provider' => 'doran', 'outcome' => 'failed', 'reason_code' => 'provider_http_503',
        ]);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_connection_timeout_is_distinguished_from_provider_response(): void
    {
        $this->configureDoran();
        Http::fake(['https://doran.example.test/*' => function () {
            $cause = new \GuzzleHttp\Exception\ConnectException('private raw transport fixture',
                new \GuzzleHttp\Psr7\Request('POST', 'https://doran.example.test/login'), null, ['errno' => 28]);
            throw new \Illuminate\Http\Client\ConnectionException('private raw transport fixture', 0, $cause);
        }]);
        $this->postJson('/api/auth/doran/login', ['username' => 'fixture', 'password' => 'fixture-password'])
            ->assertServiceUnavailable()->assertDontSee('private raw transport fixture');
        $this->assertDatabaseHas('auth_audit_events', [
            'user_id' => null, 'provider' => 'doran', 'outcome' => 'failed', 'reason_code' => 'provider_timeout',
        ]);
    }

    public function test_audit_distinguishes_provider_rejection_from_unknown_response_shape(): void
    {
        $this->configureDoran();
        $responses = Http::sequence()
            ->push(['status' => false, 'detail' => 'sensitive upstream fixture'])
            ->push(['unexpected' => true])
            ->push(['detail' => 'sensitive upstream fixture'], 422)
            ->push([], 401);
        Http::fake(['https://doran.example.test/*' => $responses]);
        foreach (['provider_login_rejected', 'provider_unrecognized_login_status', 'provider_http_422', 'invalid_credentials'] as $reason) {
            $this->postJson('/api/auth/doran/login', ['username' => 'fixture', 'password' => 'fixture-password'])
                ->assertUnauthorized()->assertDontSee('sensitive upstream fixture');
            $this->assertDatabaseHas('auth_audit_events', ['reason_code' => $reason, 'user_id' => null]);
        }
        $this->assertDatabaseCount('users', 0);
    }

    public function test_portal_login_sends_company_username_to_doran_and_starts_onboarding(): void
    {
        $this->configureDoran();
        Http::fake(['https://doran.example.test/*' => Http::response([
            'status' => true,
            'username' => 'karyawan.uji',
            'data' => ['employee_id' => 'E-42'],
        ])]);

        $this->postJson('/api/auth/login', ['username' => 'karyawan.uji', 'password' => 'fixture-password'])
            ->assertOk()->assertJsonPath('username', 'karyawan.uji')->assertJsonPath('onboarding_status', 'incomplete');
        $this->getJson('/api/auth/onboarding')->assertOk()->assertJsonPath('prefill.username', 'karyawan.uji');
        Http::assertSentCount(1);
    }

    private function configureDoran(): void
    {
        config([
            'doran.url' => 'https://doran.example.test/login',
            'doran.key' => 'fixture-key',
            'doran.subject_field' => 'data.employee_id',
        ]);
        Http::preventStrayRequests();
    }
}
