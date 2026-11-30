<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_onboarding_notifications_reach_reviewers_and_applicant(): void
    {
        $admin = $this->reviewer('admin');
        $applicant = $this->applicant();
        $id = $this->actingAs($applicant)->withSession(['auth_provider' => 'doran'])->submit()->assertCreated()->json('application_id');
        $this->getJson('/api/notifications')->assertForbidden()->assertSessionMissing('onboarding_revision');
        $this->flushSession();
        $this->actingAs($admin)->withSession(['auth_provider' => 'local'])->getJson('/api/notifications')->assertOk()->assertJsonPath('unread_count', 1)->assertJsonPath('notifications.data.0.title', 'Permohonan Creative baru');
        $this->postJson("/api/auth/creative-approvals/{$id}/decision", ['decision' => 'approved', 'role' => 'creative_designer'])->assertOk();
        $this->flushSession();
        $this->actingAs($applicant)->withSession(['auth_provider' => 'doran']);
        $oldSession = $this->app['session.store']->getId();
        $this->getJson('/api/notifications')->assertOk()->assertSessionHas('onboarding_revision')
            ->assertJsonPath('unread_count', 1)->assertJsonPath('notifications.data.0.title', 'Permohonan Creative disetujui');
        $newSession = $this->app['session.store']->getId();
        $this->assertNotSame($oldSession, $newSession);
        $this->withCredentials()->withCookie(config('session.cookie'), $newSession)
            ->getJson('/api/notifications')->assertOk()->assertSessionHas('onboarding_revision');
        $this->assertSame($newSession, $this->app['session.store']->getId());
    }

    public function test_creative_request_requires_review_and_role(): void
    {
        $applicant = $this->applicant();
        $this->getJson('/api/auth/onboarding')->assertUnauthorized();
        $this->actingAs($applicant)->getJson('/api/auth/me')->assertOk()->assertJsonPath('role', null);
        $id = $this->submit()->assertCreated()->assertJsonPath('status', 'pending')->json('application_id');
        $this->submit()->assertConflict();
        $this->getJson('/api/auth/creative-approvals')->assertForbidden();

        $detail = "/api/auth/creative-approvals/{$id}";
        $this->getJson($detail)->assertForbidden();
        $this->reviewer('manager_creative_production');
        $admin = $this->reviewer('admin');
        $response = $this->actingAs($admin)->getJson($detail)->assertOk();
        $this->assertContains(['code' => 'manager_creative_production', 'name' => 'Manajer Creative Production', 'available' => false], $response->json('roles'));

        $reviewer = $this->reviewer('spv_creative_designer');
        $decision = "/api/auth/creative-approvals/{$id}/decision";
        $this->actingAs($reviewer)->getJson('/api/auth/creative-approvals')->assertOk()->assertJsonPath('data.0.id', $id);
        $this->getJson($detail)->assertOk()->assertJsonPath('application.department_name', 'Creative')->assertJsonPath('application.submitted_name', 'Pemohon Uji')->assertJsonPath('application.current_whatsapp_number', '+628123456789')->assertJsonPath('application.role_code', null)->assertJsonCount(4, 'roles');
        $this->postJson($decision, ['decision' => 'approved'])->assertUnprocessable();
        $this->postJson($decision, ['decision' => 'approved', 'role' => 'manager_creative_production'])->assertForbidden();
        $this->postJson($decision, ['decision' => 'approved', 'role' => 'creative_designer'])->assertOk();
        $this->postJson($decision, ['decision' => 'approved', 'role' => 'creative_designer'])->assertConflict();

        $this->getJson($detail)->assertOk()->assertJsonPath('application.status', 'approved')->assertJsonPath('application.role_code', 'creative_designer')->assertJsonPath('application.role_name', 'Creative Designer')->assertJsonCount(0, 'roles');

        $this->actingAs($applicant)->getJson('/api/auth/me')->assertOk()->assertJsonPath('role', 'creative_designer');
    }

    public function test_rejected_applicant_can_resubmit_after_new_session_after_deletion(): void
    {
        $applicant = $this->applicant();
        $id = $this->actingAs($applicant)->submit()->assertCreated()->json('application_id');
        $this->actingAs($this->reviewer('admin'))->postJson("/api/auth/creative-approvals/{$id}/decision", [
            'decision' => 'rejected',
        ])->assertOk();

        $this->actingAs($applicant)->withSession(['creative_application_id' => $id])->submit()->assertConflict();
        $this->getJson('/api/auth/onboarding')->assertOk()->assertJsonPath('status', 'rejected')->assertJsonPath('application', null);
        $this->flushSession();
        $this->submit()->assertCreated()->assertJsonPath('status', 'pending');
        $this->assertDatabaseMissing('creative_approval_requests', ['id' => $id]);
        $this->assertDatabaseCount('creative_approval_requests', 1);
    }

    public function test_non_creative_applicant_gets_user_role_and_normalized_contact(): void
    {
        $applicant = $this->applicant();
        $department = DB::table('departments')->insertGetId(['code' => 'test', 'name' => 'Divisi Uji']);
        $this->actingAs($applicant)->submit($department)->assertCreated()->assertJsonPath('status', 'completed');
        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('role', 'user');
        $this->assertDatabaseHas('users', ['id' => $applicant->id, 'whatsapp_number' => '+628123456789']);
    }

    public function test_department_change_restarts_creative_approval_and_rejects_repeated_requests(): void
    {
        $user = $this->applicant();
        $other = DB::table('departments')->insertGetId(['code' => 'other', 'name' => 'Lain']);
        $this->actingAs($user)->submit($other)->assertCreated();
        $this->withSession(['auth_provider' => 'doran'])
            ->patchJson('/api/auth/department', ['department_id' => 1])
            ->assertOk()->assertJsonPath('status', 'pending');
        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('role', null);
        $this->patchJson('/api/auth/department', ['department_id' => $other])->assertConflict();
        $this->assertDatabaseHas('creative_approval_requests', ['user_id' => $user->id, 'status' => 'pending']);
        $this->assertDatabaseMissing('user_roles', ['user_id' => $user->id, 'ended_at' => null]);
    }

    public function test_admin_can_change_another_account_and_other_users_cannot(): void
    {
        $user = $this->applicant();
        $other = DB::table('departments')->insertGetId(['code' => 'other', 'name' => 'Lain']);
        $this->actingAs($user)->submit($other)->assertCreated();
        $admin = $this->reviewer('admin');
        $endpoint = "/api/auth/local/accounts/{$user->id}/department";
        $this->actingAs($user)->withSession(['auth_provider' => 'doran'])
            ->patchJson($endpoint, ['department_id' => 1])->assertForbidden();
        $this->flushSession();
        $this->actingAs($admin)->withSession(['auth_provider' => 'local'])
            ->patchJson($endpoint, ['department_id' => 1])->assertUnprocessable();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'department_id' => $other]);
        $payload = ['department_id' => 1, 'reason' => 'Koreksi divisi yang telah diverifikasi.'];
        $this->patchJson($endpoint, $payload)->assertOk()->assertJsonPath('status', 'pending');
        $this->patchJson($endpoint, $payload)->assertConflict();
        $this->assertDatabaseCount('account_admin_events', 1);
        $audit = DB::table('account_admin_events')->where('action', 'department')->first();
        $this->assertSame($admin->id, (int) $audit->actor_id);
        $this->assertSame($payload['reason'], $audit->reason);
        $this->assertSame(['from' => $other, 'to' => 1], json_decode($audit->changes, true)['department_id']);
        $this->assertDatabaseHas('creative_approval_requests', ['user_id' => $user->id, 'status' => 'pending']);
    }

    private function submit(int $department = 1): TestResponse
    {
        return $this->postJson('/api/auth/onboarding', [
            'name' => 'Pemohon Uji', 'department_id' => $department, 'whatsapp_number' => '0812 3456 789',
        ]);
    }

    private function applicant(): User
    {
        $user = User::factory()->create();
        DB::table('auth_identities')->insert([
            'user_id' => $user->id, 'provider' => 'doran',
            'provider_subject' => (string) $user->id, 'username' => 'fixture-'.$user->id,
        ]);

        return $user;
    }

    private function reviewer(string $code): User
    {
        $user = User::factory()->create();
        DB::table('user_roles')->insert([
            'user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', $code)->value('id'), 'assigned_at' => now(),
        ]);

        return $user;
    }
}
