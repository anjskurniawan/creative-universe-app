<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OwnAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_read_and_update_only_own_name_and_whatsapp(): void
    {
        $user = $this->doranUser('completed');
        $other = $this->doranUser('completed');
        $this->getJson('/api/auth/account')->assertUnauthorized();
        $this->actingAs($user)->withSession(['auth_provider' => 'doran'])
            ->getJson('/api/auth/account')->assertOk()->assertJsonPath('username', 'doran-'.$user->id);
        $this->patchJson('/api/auth/account', ['name' => 'Nama Baru', 'whatsapp_number' => '0812 3456 789'])
            ->assertOk()->assertJsonPath('whatsapp_number', '+628123456789');
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Nama Baru', 'whatsapp_number' => '+628123456789']);
        $this->assertDatabaseMissing('users', ['id' => $other->id, 'name' => 'Nama Baru']);
        foreach (['email', 'username', 'password', 'department_id', 'user_id'] as $field) {
            $this->patchJson('/api/auth/account', [$field => 'unexpected'])->assertForbidden();
        }
        $this->patchJson('/api/auth/account', ['name' => '  '])->assertUnprocessable();
        $this->patchJson('/api/auth/account', ['whatsapp_number' => '123'])->assertUnprocessable();
    }

    public function test_incomplete_onboarding_cannot_use_profile_edit(): void
    {
        $user = $this->doranUser('pending');
        $this->actingAs($user)->withSession(['auth_provider' => 'doran'])
            ->patchJson('/api/auth/account', ['name' => 'Changed'])->assertForbidden();
    }

    public function test_logout_all_invalidates_other_sessions_and_tokens(): void
    {
        $user = $this->doranUser('completed');
        $token = $user->createToken('fixture');
        $this->actingAs($user)->withSession(['auth_provider' => 'doran', 'account_session_version' => 0])
            ->postJson('/api/auth/logout-all')->assertNoContent();
        $this->assertGuest();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'session_version' => 1]);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->accessToken->id]);
        $this->actingAs($user->fresh())->withSession(['auth_provider' => 'doran', 'account_session_version' => 0])
            ->getJson('/api/auth/account')->assertUnauthorized();
        $this->actingAs($user->fresh())->withSession(['auth_provider' => 'doran', 'account_session_version' => 1])
            ->getJson('/api/auth/account')->assertOk();
    }

    private function doranUser(string $status): User
    {
        $user = User::factory()->create();
        DB::table('auth_identities')->insert([
            'user_id' => $user->id, 'provider' => 'doran', 'provider_subject' => 'employee-'.$user->id,
            'username' => 'doran-'.$user->id,
        ]);
        DB::table('onboarding_states')->insert([
            'user_id' => $user->id, 'status' => $status, 'submitted_at' => now(),
            'completed_at' => $status === 'completed' ? now() : null,
        ]);

        return $user;
    }
}
