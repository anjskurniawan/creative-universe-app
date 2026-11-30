<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_actions_preserve_history_and_enforce_role_and_permission_boundaries(): void
    {
        $admin = $this->account('admin');
        $target = $this->account('user');
        $url = "/api/auth/local/accounts/{$target->id}/management";
        $reason = ['reason' => 'Koreksi data'];

        $this->postJson($url, $reason + ['action' => 'permission', 'permission' => 'assessment.hrd', 'enabled' => true])->assertUnauthorized();
        $this->actingAs($target)->withSession(['auth_provider' => 'doran'])
            ->postJson($url, $reason + ['action' => 'permission', 'permission' => 'assessment.hrd', 'enabled' => true])->assertForbidden();
        $this->flushSession();
        $this->actingAs($admin)->withSession(['auth_provider' => 'local'])
            ->postJson($url, $reason + ['action' => 'permission', 'permission' => 'assessment.hrd', 'enabled' => true])->assertOk();
        $this->postJson($url, $reason + ['action' => 'permission', 'permission' => 'assessment.hrd', 'enabled' => true])->assertOk();
        $this->assertDatabaseCount('user_permissions', 1);
        $this->postJson($url, $reason + ['action' => 'role', 'role' => 'creative_designer'])->assertConflict();
        $this->postJson($url, $reason + ['action' => 'permission', 'enabled' => false])->assertOk();
        $this->assertNotNull(DB::table('user_permissions')->value('ended_at'));
        $this->postJson($url, $reason + ['action' => 'role', 'role' => null])->assertOk();
        $this->assertDatabaseMissing('user_roles', ['user_id' => $target->id, 'ended_at' => null]);
        $this->assertDatabaseCount('account_admin_events', 3);
        $this->getJson("/api/auth/local/accounts/{$target->id}/history")->assertOk()
            ->assertJsonPath('administrative.total', 3);
    }

    public function test_profile_reset_and_session_revocation_are_audited_without_passwords(): void
    {
        $admin = $this->account('admin');
        $target = $this->account('admin');
        DB::table('auth_identities')->insert([
            'user_id' => $target->id, 'provider' => 'local', 'provider_subject' => 'target',
            'username' => 'target', 'password_hash' => Hash::make('oldpwd'),
        ]);
        $url = "/api/auth/local/accounts/{$target->id}/management";
        $this->flushSession();
        $this->actingAs($admin)->withSession(['auth_provider' => 'local'])
            ->postJson($url, ['action' => 'profile', 'name' => 'Nama Baru', 'reason' => 'Koreksi'])->assertOk();
        $this->postJson($url, ['action' => 'reset_password', 'password' => 'newpwd', 'reason' => 'Pemulihan'])->assertOk();
        $this->assertTrue(Hash::check('newpwd', DB::table('auth_identities')->where('user_id', $target->id)->value('password_hash')));
        $this->assertDatabaseHas('users', ['id' => $target->id, 'session_version' => 1, 'name' => 'Nama Baru']);
        $this->postJson($url, ['action' => 'revoke_sessions', 'reason' => 'Perangkat hilang'])->assertOk();
        $this->assertDatabaseHas('users', ['id' => $target->id, 'session_version' => 2]);
        $events = DB::table('account_admin_events')->get()->toJson();
        $this->assertStringNotContainsString('newpwd', $events);
    }

    public function test_account_directory_filters_and_membership_are_visible_to_admin(): void
    {
        $admin = $this->account('admin');
        DB::table('auth_identities')->insert([
            'user_id' => $admin->id, 'provider' => 'local', 'provider_subject' => 'admin-test',
            'username' => 'admin-test', 'password_hash' => Hash::make('fixture-password'),
        ]);
        $target = $this->account('user');
        DB::table('users')->where('id', $target->id)->update(['name' => 'Target Dicari']);
        DB::table('creative_memberships')->insert(['user_id' => $target->id, 'joined_at' => now()]);
        $this->flushSession();
        $this->actingAs($admin)->withSession(['auth_provider' => 'local'])
            ->getJson('/api/auth/local/accounts?q=Target&role=user&access_status=active')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $target->id);
        $this->getJson("/api/auth/local/accounts/{$target->id}")
            ->assertOk()->assertJsonCount(1, 'memberships')->assertJsonCount(0, 'permissions');
    }

    public function test_admin_cannot_edit_doran_credentials_or_email_even_for_mixed_identity(): void
    {
        $admin = $this->account('admin');
        $target = $this->account('user');
        DB::table('auth_identities')->insert([
            ['user_id' => $target->id, 'provider' => 'doran', 'provider_subject' => 'd-1', 'username' => 'doran-user', 'password_hash' => null],
            ['user_id' => $target->id, 'provider' => 'local', 'provider_subject' => 'l-1', 'username' => 'local-user', 'password_hash' => Hash::make('oldpwd')],
        ]);
        $url = "/api/auth/local/accounts/{$target->id}/management";
        $this->flushSession();
        $this->actingAs($admin)->withSession(['auth_provider' => 'local']);
        foreach ([
            ['action' => 'profile', 'email' => 'changed@example.test', 'reason' => 'uji'],
            ['action' => 'profile', 'email' => null, 'reason' => 'uji'],
            ['action' => 'username', 'username' => 'changed', 'reason' => 'uji'],
            ['action' => 'reset_password', 'password' => 'newpwd', 'reason' => 'uji'],
        ] as $payload) {
            $this->postJson($url, $payload)->assertForbidden();
        }
        $this->postJson($url, ['action' => 'profile', 'name' => 'Nama baru', 'reason' => 'uji'])->assertOk();
        $this->assertDatabaseHas('users', ['id' => $target->id, 'name' => 'Nama baru']);
    }

    public function test_role_management_respects_hierarchy_and_records_the_actor(): void
    {
        $manager = $this->account('manager_creative_production');
        $supervisor = $this->account('spv_creative_designer');
        $designer = $this->account('creative_designer');
        foreach ([$manager, $supervisor, $designer] as $member) {
            DB::table('users')->where('id', $member->id)->update(['department_id' => 1]);
            DB::table('onboarding_states')->insert(['user_id' => $member->id, 'status' => 'completed', 'submitted_at' => now(), 'completed_at' => now()]);
        }
        $change = fn ($id) => "/api/auth/local/accounts/{$id}/management";
        $payload = ['action' => 'role', 'role' => 'creative_video', 'reason' => 'Perubahan tugas'];
        $this->actingAs($supervisor)->withSession(['auth_provider' => 'doran'])
            ->postJson($change($manager->id), $payload)->assertForbidden();
        $this->postJson($change($designer->id), $payload)->assertOk();
        $this->postJson($change($designer->id), ['action' => 'role', 'role' => 'spv_creative_designer', 'reason' => 'uji'])->assertForbidden();
        $this->flushSession();
        $this->actingAs($manager)->withSession(['auth_provider' => 'doran'])->postJson($change($supervisor->id), $payload)->assertOk();
        $this->assertDatabaseHas('account_admin_events', ['actor_id' => $manager->id, 'user_id' => $supervisor->id, 'action' => 'role']);
        $this->flushSession();
        $this->actingAs($designer)->withSession(['auth_provider' => 'doran'])->postJson($change($supervisor->id), $payload)->assertForbidden();
    }

    private function account(string $role): User
    {
        $user = User::factory()->create();
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', $role)->value('id'), 'assigned_at' => now()]);

        return $user;
    }
}
