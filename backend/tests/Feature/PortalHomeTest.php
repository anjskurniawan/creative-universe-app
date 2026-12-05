<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PortalHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_follows_onboarding_and_current_role(): void
    {
        $user = User::factory()->create();
        DB::table('auth_identities')->insert([
            'user_id' => $user->id, 'provider' => 'doran',
            'provider_subject' => 'home-fixture', 'username' => 'home-fixture',
        ]);
        DB::table('onboarding_states')->insert([
            'user_id' => $user->id, 'status' => 'pending', 'submitted_at' => now(),
        ]);
        $this->getJson('/api/home')->assertUnauthorized();
        $pending = $this->actingAs($user)->withSession(['auth_provider' => 'doran'])
            ->getJson('/api/home')->assertOk()->assertJsonPath('screen', 'onboarding');
        $this->assertContains('onboarding', $pending->json('actions'));
        $pending->assertJsonPath('modules', []);
        $this->getJson('/api/home?target_type=support_ticket&target_id=1')->assertOk()
            ->assertJsonPath('resume.status', 'onboarding_required');
        $this->assertNotContains('messages', $pending->json('actions'));

        DB::table('onboarding_states')->where('user_id', $user->id)->update(['status' => 'completed']);
        $this->assignRole($user, 'user');
        DB::table('user_permissions')->insert([
            'user_id' => $user->id, 'permission' => 'assessment.hrd', 'granted_by_user_id' => $user->id, 'granted_at' => now(),
        ]);
        $standard = $this->getJson('/api/home')->assertOk()
            ->assertJsonPath('screen', 'user')->assertJsonPath('summary.unread_notifications', 0)
            ->assertJsonMissingPath('summary.pending_creative_approvals');
        $this->assertContains('messages', $standard->json('actions'));
        $standardModules = collect($standard->json('modules'))->keyBy('code');
        $this->assertSame('available', $standardModules['messages']['status']);
        $this->assertSame('not_released', $standardModules['creative_space_assessment']['status']);
        $this->assertSame([], $standardModules['creative_space_assessment']['actions']);
        $this->assertFalse($standardModules->has('form_builder'));
        $this->assertNotContains('creative_approvals', $standard->json('actions'));
        $this->assertNotContains('leadership_dashboard', $standard->json('actions'));
        $this->getJson('/api/creative-leadership/dashboard')->assertForbidden();

        DB::table('user_roles')->where('user_id', $user->id)->update(['ended_at' => now()]);
        $this->assignRole($user, 'spv_creative_designer');
        $reviewer = $this->getJson('/api/home')->assertOk()
            ->assertJsonPath('screen', 'creative')->assertJsonPath('summary.pending_creative_approvals', 0);
        $this->assertContains('creative_approvals', $reviewer->json('actions'));
        $this->assertNotContains('account_list', $reviewer->json('actions'));
        $this->assertNotContains('admin_dashboard', $reviewer->json('actions'));
        $this->getJson('/api/admin/dashboard')->assertForbidden();
        $this->getJson('/api/auth/creative-approvals')->assertOk();
        $this->assertContains('leadership_dashboard', $reviewer->json('actions'));
        $reviewerModules = collect($reviewer->json('modules'))->keyBy('code');
        $this->assertTrue($reviewerModules->has('odcs_design'));
        $this->assertFalse($reviewerModules->has('odcs_video_photo'));
        $this->assertTrue($reviewerModules->has('form_builder'));
        $this->getJson('/api/creative-leadership/dashboard')->assertOk()
            ->assertJsonPath('role', 'spv_creative_designer')
            ->assertJsonPath('pending_creative_approvals', 0)
            ->assertJsonPath('open_support_tickets', 0);

        DB::table('user_roles')->where('user_id', $user->id)->update(['ended_at' => now()]);
        $this->assignRole($user, 'manager_creative_production');
        $this->getJson('/api/creative-leadership/dashboard')->assertOk()
            ->assertJsonPath('role', 'manager_creative_production');
    }

    public function test_catalog_reads_current_visibility_and_status_without_granting_endpoint_access(): void
    {
        $user = $this->completedDoranUser();
        $this->actingAs($user);
        $modules = fn () => collect($this->getJson('/api/home')->assertOk()
            ->assertJsonPath('modules_status', 'available')->json('modules'))->keyBy('code');

        $this->assertSame('/api/messages/conversations', $modules()['messages']['actions'][0]['path']);
        DB::table('modules')->where('code', 'messages')->update(['status' => 'disabled', 'name' => 'Percakapan']);
        $disabled = $modules()['messages'];
        $this->assertSame(['Percakapan', 'disabled', []], [$disabled['name'], $disabled['status'], $disabled['actions']]);
        $this->getJson('/api/messages/conversations')->assertOk();

        $userRole = DB::table('roles')->where('code', 'user')->value('id');
        DB::table('role_permissions')->where('role_id', $userRole)
            ->where('module_id', DB::table('modules')->where('code', 'messages')->value('id'))->delete();
        $this->assertFalse($modules()->has('messages'));

        DB::table('role_permissions')->insert([
            'role_id' => $userRole, 'module_id' => DB::table('modules')->where('code', 'admin_dashboard')->value('id'),
            'action' => 'view', 'scope' => 'navigation',
        ]);
        $this->assertFalse($modules()->has('admin_dashboard'));
        $this->getJson('/api/admin/dashboard')->assertForbidden();

        DB::table('modules')->where('code', 'odcs_request')->update(['status' => 'available', 'route' => '/api/odcs']);
        $this->assertSame('not_released', $modules()['odcs_request']['status']);
        $this->assertSame([], $modules()['odcs_request']['actions']);
    }

    public function test_home_remains_available_if_catalog_cannot_be_read(): void
    {
        $user = $this->completedDoranUser();
        DB::statement('ALTER TABLE role_permissions RENAME TO catalog_fixture_unavailable');
        $response = $this->actingAs($user)->getJson('/api/home')->assertOk()
            ->assertJsonPath('modules_status', 'unavailable')->assertJsonPath('modules', [])
            ->assertJsonPath('summary.unread_notifications', 0);
        $this->assertContains('logout', $response->json('actions'));
    }

    public function test_home_resume_checks_current_object_access_and_never_accepts_redirect_urls(): void
    {
        $reporter = User::factory()->create();
        $other = User::factory()->create();
        foreach ([$reporter, $other] as $user) {
            DB::table('auth_identities')->insert([
                'user_id' => $user->id, 'provider' => 'doran',
                'provider_subject' => (string) $user->id, 'username' => 'home-target-'.$user->id,
            ]);
            DB::table('onboarding_states')->insert(['user_id' => $user->id, 'status' => 'completed', 'submitted_at' => now()]);
            $this->assignRole($user, 'user');
        }
        $ticket = DB::table('support_tickets')->insertGetId([
            'reporter_user_id' => $reporter->id, 'client_request_id' => (string) \Illuminate\Support\Str::uuid(),
            'module_code' => 'home', 'summary' => 'Tiket', 'description' => 'Data privat',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $path = '/api/home?target_type=support_ticket&target_id='.$ticket;
        $this->getJson($path)->assertUnauthorized();
        $this->actingAs($reporter)->getJson($path)->assertOk()
            ->assertJsonPath('resume.path', '/api/support/tickets/'.$ticket)
            ->assertJsonPath('resume.method', 'GET');
        $this->actingAs($other)->getJson($path)->assertOk()->assertJsonPath('resume', ['status' => 'unavailable']);
        $this->getJson('/api/home?target_type=https%3A%2F%2Fexample.invalid&target_id=1')->assertUnprocessable();
        $this->getJson('/api/home?target_type=conversation')->assertUnprocessable();
        app(\App\Services\NotificationCenter::class)->record('support', 'fixture', '1', 'support_ticket', (string) $ticket, 'Fixture', [$reporter->id]);
        $notificationId = DB::table('notifications')->value('id');
        $notification = '/api/home?target_type=notification&target_id='.$notificationId;
        $this->actingAs($reporter)->getJson($notification)->assertOk()
            ->assertJsonPath('resume.path', '/api/notifications/'.$notificationId.'/open')
            ->assertJsonPath('resume.method', 'POST');
        $this->assertNull(DB::table('notification_recipients')->where('notification_id', $notificationId)->value('read_at'));
        DB::table('support_tickets')->where('id', $ticket)->update(['reporter_user_id' => $other->id]);
        $this->getJson($notification)->assertOk()->assertJsonPath('resume.status', 'unavailable');
    }

    public function test_admin_dashboard_requires_active_local_admin_and_counts_pending_requests(): void
    {
        $admin = User::factory()->create();
        $this->assignRole($admin, 'admin');
        DB::table('auth_identities')->insert([
            'user_id' => $admin->id, 'provider' => 'local', 'provider_subject' => 'dashboard-admin',
            'username' => 'dashboard-admin', 'password_hash' => 'fixture-hash',
        ]);
        $applicant = User::factory()->create();
        DB::table('creative_approval_requests')->insert([
            'user_id' => $applicant->id, 'pending_user_id' => $applicant->id,
            'department_id' => DB::table('departments')->where('code', 'creative')->value('id'),
            'submitted_name' => $applicant->name, 'status' => 'pending', 'created_at' => now(),
        ]);

        $this->getJson('/api/admin/dashboard')->assertUnauthorized();
        $this->actingAs($admin)->withSession(['auth_provider' => 'local'])
            ->getJson('/api/admin/dashboard')->assertOk()
            ->assertJsonPath('pending_creative_approvals', 1)
            ->assertJsonPath('accounts.active', 2)
            ->assertJsonPath('services.database', 'reachable')
            ->assertJsonStructure(['checked_at']);
        DB::table('auth_audit_events')->insert([
            'user_id' => $applicant->id, 'provider' => 'doran', 'outcome' => 'failed',
            'device_label' => 'private fixture', 'created_at' => '2026-11-27 09:00:00',
        ]);
        DB::table('account_access_events')->insert([
            'actor_id' => $admin->id, 'user_id' => $applicant->id, 'previous_status' => 'active',
            'new_status' => 'suspended', 'reason' => 'private fixture', 'created_at' => '2026-11-26 08:00:00',
        ]);
        $activity = '/api/admin/dashboard/activity';
        $this->getJson($activity)->assertOk()->assertJsonPath('total', 2);
        $this->getJson($activity.'?source=login&outcome=failed&from=2026-11-27&to=2026-11-27&target_id='.$applicant->id)
            ->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.action', 'doran')
            ->assertJsonMissingPath('data.0.device_label');
        $this->getJson($activity.'?actor_id='.$admin->id)->assertOk()
            ->assertJsonPath('total', 1)->assertJsonPath('data.0.action', 'suspended')
            ->assertJsonMissingPath('data.0.reason');
        $this->getJson($activity.'?from=2026-11-27&to=2026-11-26')->assertUnprocessable();
        $ticket = $this->postJson('/api/support/tickets', [
            'client_request_id' => (string) \Illuminate\Support\Str::uuid(),
            'module_code' => 'home',
            'summary' => 'Kendala Home',
            'description' => 'Catatan privat laporan.',
        ])->assertCreated()->json('id');
        $this->getJson('/api/admin/dashboard')->assertJsonPath('open_support_tickets', 1);
        $this->getJson($activity.'?source=support&target_id='.$admin->id)
            ->assertOk()->assertJsonPath('data.0.ticket_id', $ticket)->assertJsonPath('data.0.action', 'open')
            ->assertJsonMissingPath('data.0.description');
        $actions = $this->getJson('/api/home')->json('actions');
        $this->assertContains('admin_dashboard', $actions);
        $this->assertContains('help_and_support', $actions);
        $this->getJson('/api/creative-leadership/dashboard')->assertForbidden();
        DB::table('user_roles')->where('user_id', $admin->id)->update(['ended_at' => now()]);
        $this->getJson('/api/admin/dashboard')->assertForbidden();
        $this->getJson('/api/admin/dashboard/activity')->assertForbidden();
    }

    public function test_admin_can_read_grouped_broadcast_incident_when_pusher_is_failing(): void
    {
        $admin = User::factory()->create();
        $reporter = User::factory()->create();
        $this->assignRole($admin, 'admin');
        DB::table('auth_identities')->insert([
            'user_id' => $admin->id, 'provider' => 'local', 'provider_subject' => 'incident-admin',
            'username' => 'incident-admin', 'password_hash' => 'fixture-hash',
        ]);
        $path = '/api/admin/dashboard/broadcast-incidents';
        $this->actingAs($reporter)->getJson($path)->assertForbidden();

        $chat = DB::table('conversations')->insertGetId(['kind' => 'direct', 'status' => 'active', 'created_at' => now()]);
        \Illuminate\Support\Facades\Event::listen(\App\Events\ConversationUpdated::class,
            fn () => throw new \RuntimeException('Broadcast fixture'));
        $service = app(\App\Services\ConversationBroadcasts::class);
        foreach (['a', 'b'] as $client) {
            $message = DB::table('messages')->insertGetId([
                'conversation_id' => $chat, 'sender_user_id' => $reporter->id, 'body' => 'Fixture',
                'kind' => 'text', 'client_send_id' => $client, 'sent_at' => now(),
            ]);
            $service->record($message, $chat);
        }
        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->assertSame(2, $service->run());
            $this->travel(10)->minutes();
        }
        $this->assertSame(0, $service->run());
        $this->assertSame(2, DB::table('conversation_broadcasts')->where('status', 'exhausted')->count());
        $this->actingAs($admin)->withSession(['auth_provider' => 'local'])->getJson($path)->assertOk()
            ->assertJsonPath('total', 1)->assertJsonPath('data.0.channel', 'conversation')
            ->assertJsonPath('data.0.failed_signals', 2)->assertJsonMissingPath('data.0.message_id');
    }

    private function completedDoranUser(): User
    {
        $user = User::factory()->create();
        DB::table('auth_identities')->insert([
            'user_id' => $user->id, 'provider' => 'doran', 'provider_subject' => 'catalog-fixture', 'username' => 'catalog-fixture',
        ]);
        DB::table('onboarding_states')->insert([
            'user_id' => $user->id, 'status' => 'completed', 'submitted_at' => now(), 'completed_at' => now(),
        ]);
        $this->assignRole($user, 'user');

        return $user;
    }

    private function assignRole(User $user, string $code): void
    {
        DB::table('user_roles')->insert([
            'user_id' => $user->id,
            'role_id' => DB::table('roles')->where('code', $code)->value('id'),
            'assigned_at' => now(),
        ]);
    }
}
