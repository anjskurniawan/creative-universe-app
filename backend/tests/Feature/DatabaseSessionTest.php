<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_session_preserves_login_across_requests_and_logout_revokes_it(): void
    {
        config(['session.driver' => 'database', 'session.encrypt' => true, 'session.lottery' => [0, 100]]);
        $user = User::factory()->create();
        DB::table('user_roles')->insert([
            'user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', 'admin')->value('id'),
            'assigned_at' => now(),
        ]);
        DB::table('auth_identities')->insert([
            'user_id' => $user->id, 'provider' => 'local', 'provider_subject' => 'session-test',
            'username' => 'session-test', 'password_hash' => Hash::make('fixture-password'),
        ]);

        $this->postJson('/api/auth/local/login', ['username' => 'session-test', 'password' => 'fixture-password'])
            ->assertOk();
        $stored = DB::table('sessions')->where('user_id', $user->id)->first();
        $this->assertNotNull($stored);
        $encrypted = base64_decode($stored->payload, true);
        $this->assertIsString($encrypted);
        $this->assertStringNotContainsString('auth_provider', $encrypted);
        $this->assertStringContainsString('auth_provider', app('encrypter')->decrypt($encrypted));
        $this->withCredentials()->withCookie(config('session.cookie'), $stored->id);

        $this->resetRequestState();
        $this->getJson('/api/home')->assertOk()->assertJsonPath('screen', 'admin');
        $this->resetRequestState();
        $this->postJson('/api/auth/logout')->assertNoContent();
        $this->assertDatabaseMissing('sessions', ['id' => $stored->id]);
        $this->resetRequestState();
        $this->getJson('/api/home')->assertUnauthorized();
    }

    private function resetRequestState(): void
    {
        app('auth')->forgetGuards();
        app('session')->forgetDrivers();
        app()->forgetInstance('session.store');
    }
}
