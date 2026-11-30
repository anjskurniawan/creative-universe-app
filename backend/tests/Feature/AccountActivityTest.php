<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_activity_and_revoking_a_single_device(): void
    {
        $user = User::factory()->create();
        DB::table('auth_identities')->insert([
            'user_id' => $user->id, 'provider' => 'local', 'provider_subject' => 'fixture',
            'username' => 'fixture', 'password_hash' => Hash::make('secret-test'),
        ]);
        DB::table('user_roles')->insert([
            'user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', 'admin')->value('id'), 'assigned_at' => now(),
        ]);
        $this->postJson('/api/auth/local/login', ['username' => 'fixture', 'password' => 'wrong'])->assertUnauthorized();
        $this->postJson('/api/auth/local/login', ['username' => 'fixture', 'password' => 'secret-test'])->assertOk();
        $this->getJson('/api/auth/account/login-history')->assertOk()->assertJsonPath('total', 2);
        $firstToken = session('device_session_token');
        $firstId = DB::table('account_device_sessions')->where('token_hash', hash('sha256', $firstToken))->value('id');

        $this->flushSession();
        $this->postJson('/api/auth/local/login', ['username' => 'fixture', 'password' => 'secret-test'])->assertOk();
        $secondToken = session('device_session_token');
        $response = $this->getJson('/api/auth/account/sessions')->assertOk()->assertJsonCount(2);
        $this->assertCount(1, collect($response->json())->where('current', true));
        $secondId = DB::table('account_device_sessions')->where('token_hash', hash('sha256', $secondToken))->value('id');
        $this->deleteJson("/api/auth/account/sessions/{$secondId}")->assertUnprocessable();
        $this->deleteJson("/api/auth/account/sessions/{$firstId}")->assertNoContent();
        $this->getJson('/api/auth/account/sessions')->assertJsonCount(1);

        $this->actingAs($user->fresh())->withSession(['auth_provider' => 'local', 'device_session_token' => $firstToken])
            ->getJson('/api/auth/account/sessions')->assertUnauthorized();
    }

    public function test_cannot_revoke_another_users_device_and_unknown_events_are_not_exposed(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $id = DB::table('account_device_sessions')->insertGetId([
            'user_id' => $other->id, 'token_hash' => hash('sha256', 'other'),
            'provider' => 'doran', 'session_version' => 0, 'created_at' => now(), 'last_activity_at' => now(),
        ]);
        DB::table('auth_audit_events')->insert(['user_id' => null, 'provider' => 'doran', 'outcome' => 'failed', 'created_at' => now()]);
        $this->actingAs($owner)->withSession(['auth_provider' => 'local'])
            ->deleteJson("/api/auth/account/sessions/{$id}")->assertNotFound();
        $this->getJson('/api/auth/account/login-history')->assertOk()->assertJsonPath('total', 0);
    }
}
