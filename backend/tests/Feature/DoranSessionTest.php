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
