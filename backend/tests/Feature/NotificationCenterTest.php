<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;
class NotificationCenterTest extends TestCase {
    use RefreshDatabase;
    private function account(string $role): User {
        $creative = in_array($role, ['creative_designer', 'manager_creative_production'], true);
        $department = $creative ? DB::table('departments')->where('code', 'creative')->value('id') : DB::table('departments')->insertGetId(['code' => uniqid('other'), 'name' => 'Lain']);
        $user = User::factory()->create(['department_id' => $department]);
        DB::table('onboarding_states')->insert(['user_id' => $user->id, 'status' => 'completed', 'submitted_at' => now(), 'completed_at' => now()]);
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', $role)->value('id'), 'assigned_at' => now()]);
        return $user;
    }
    public function test_message_notification_is_private_idempotent_and_open_checks_current_membership(): void {
        Event::fake([\App\Events\NotificationUpdated::class]);
        $sender = $this->account('creative_designer'); $recipient = $this->account('user'); $stranger = $this->account('user');
        $this->actingAs($sender); $chat = $this->postJson('/api/messages/conversations', ['user_id' => $recipient->id])->json('id');
        $body = ['body' => 'Rahasia', 'client_send_id' => 'stable'];
        $this->postJson("/api/messages/conversations/$chat/messages", $body)->assertOk();
        $this->postJson("/api/messages/conversations/$chat/messages", $body)->assertOk();
        $this->assertDatabaseCount('notifications', 1); $this->assertDatabaseCount('notification_recipients', 1);
        Event::assertDispatchedTimes(\App\Events\NotificationUpdated::class, 1);
        $this->getJson('/api/notifications')->assertJsonPath('unread_count', 0);
        $list = $this->actingAs($recipient)->getJson('/api/notifications?unread=1')->assertOk()->assertJsonPath('unread_count', 1)->assertJsonPath('notifications.data.0.title', 'Pesan baru');
        $id = $list->json('notifications.data.0.id');
        $this->actingAs($stranger)->postJson("/api/notifications/$id/open")->assertNotFound();
        DB::table('conversation_members')->where('conversation_id', $chat)->where('user_id', $recipient->id)->update(['left_at' => now()]);
        $this->actingAs($recipient)->postJson("/api/notifications/$id/open")->assertOk()->assertJsonPath('available', false)->assertJsonPath('target_id', null);
        $this->getJson('/api/notifications')->assertJsonPath('unread_count', 0);
    }
    public function test_muted_message_keeps_history_without_realtime_signal_and_read_all_is_per_user(): void {
        Event::fake([\App\Events\NotificationUpdated::class]);
        $sender = $this->account('creative_designer'); $recipient = $this->account('user');
        $this->actingAs($sender); $chat = $this->postJson('/api/messages/conversations', ['user_id' => $recipient->id])->json('id');
        $this->actingAs($recipient)->patchJson("/api/messages/conversations/$chat/preferences", ['is_muted' => true])->assertOk();
        $this->actingAs($sender)->postJson("/api/messages/conversations/$chat/messages", ['body' => 'x', 'client_send_id' => 'm'])->assertOk();
        Event::assertNotDispatched(\App\Events\NotificationUpdated::class);
        $this->actingAs($recipient)->getJson('/api/notifications')->assertJsonPath('unread_count', 1);
        $this->postJson('/api/notifications/read-all')->assertNoContent();
        $this->getJson('/api/notifications')->assertJsonPath('unread_count', 0);
    }
    public function test_grouped_notifications_keep_unread_items_and_open_exact_message(): void
    {
        $sender = $this->account('creative_designer');
        $recipient = $this->account('user');
        $outsider = $this->account('user');
        $chat = $this->actingAs($sender)->postJson('/api/messages/conversations', ['user_id' => $recipient->id])->json('id');
        $path = "/api/messages/conversations/{$chat}/messages";
        $older = $this->postJson($path, ['body' => 'Sebelumnya', 'client_send_id' => 'first'])->assertOk()->json('id');
        $newer = $this->postJson($path, ['body' => 'Terakhir', 'client_send_id' => 'second'])->assertOk()->json('id');
        $this->actingAs($recipient);
        $group = $this->getJson('/api/notifications?grouped=1')->assertOk()
            ->assertJsonPath('unread_count', 2)->assertJsonCount(1, 'notifications.data')
            ->assertJsonPath('notifications.data.0.item_count', 2)
            ->assertJsonPath('notifications.data.0.group_unread_count', 2)->json('notifications.data.0.id');
        $this->postJson("/api/notifications/{$group}/open")->assertOk()->assertJsonPath('message_id', $newer);
        $this->getJson($path.'/'.$newer)->assertOk()->assertJsonPath('body', 'Terakhir');
        $this->getJson('/api/notifications?grouped=1&unread=1')->assertOk()
            ->assertJsonPath('notifications.data.0.item_count', 1)
            ->assertJsonPath('notifications.data.0.group_unread_count', 1);
        $this->getJson($path.'/'.$older)->assertOk()->assertJsonPath('body', 'Sebelumnya');
        $this->actingAs($outsider)->getJson($path.'/'.$newer)->assertNotFound();
        $this->getJson('/api/notifications?grouped=1')->assertJsonCount(0, 'notifications.data');
    }
    public function test_failed_broadcast_is_retried_without_creating_another_notification(): void
    {
        $sender = $this->account('creative_designer');
        $recipient = $this->account('user');
        $fail = true;
        $attempts = 0;
        Event::listen(\App\Events\NotificationUpdated::class, function () use (&$fail, &$attempts) {
            $attempts++;
            if ($fail) {
                throw new \RuntimeException('fixture failure');
            }
        });
        $chat = $this->actingAs($sender)->postJson('/api/messages/conversations', ['user_id' => $recipient->id])->json('id');
        $this->postJson("/api/messages/conversations/{$chat}/messages", [
            'body' => 'Status tetap tersimpan', 'client_send_id' => 'retry-signal',
        ])->assertOk();
        $this->assertDatabaseHas('notification_broadcast_failures', ['user_id' => $recipient->id, 'status' => 'pending', 'attempts' => 1]);
        $this->artisan('creative:retry-notification-broadcasts')->expectsOutput('Sinyal dicoba ulang: 0')->assertSuccessful();
        $this->travel(2)->minutes();
        $fail = false;
        $this->artisan('creative:retry-notification-broadcasts')->expectsOutput('Sinyal dicoba ulang: 1')->assertSuccessful();
        $this->artisan('creative:retry-notification-broadcasts')->expectsOutput('Sinyal dicoba ulang: 0')->assertSuccessful();
        $this->assertSame(2, $attempts);
        $this->assertDatabaseHas('notification_broadcast_failures', ['user_id' => $recipient->id, 'status' => 'recovered', 'attempts' => 2]);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseCount('notification_recipients', 1);
        $this->actingAs($recipient)->getJson('/api/notifications')->assertJsonPath('unread_count', 1);
    }

    public function test_notification_outbox_survives_process_exit_before_first_signal(): void
    {
        $sender = $this->account('creative_designer');
        $recipient = $this->account('user');
        Event::fake([\App\Events\NotificationUpdated::class]);
        $service = app(\App\Services\NotificationBroadcastRetry::class);
        $interrupted = \Mockery::mock(\App\Services\NotificationBroadcastRetry::class)->makePartial();
        $interrupted->shouldReceive('signal')->once()->andReturnNull();
        $this->app->instance(\App\Services\NotificationBroadcastRetry::class, $interrupted);
        $chat = $this->actingAs($sender)->postJson('/api/messages/conversations', ['user_id' => $recipient->id])->json('id');
        $path = "/api/messages/conversations/$chat/messages";
        $payload = ['body' => 'Simulasi proses berhenti.', 'client_send_id' => 'notification-outbox'];
        $this->postJson($path, $payload)->assertOk();
        $this->postJson($path, $payload)->assertOk();
        Event::assertNotDispatched(\App\Events\NotificationUpdated::class);
        $this->assertDatabaseHas('notification_broadcast_failures', [
            'user_id' => $recipient->id, 'notification_id' => DB::table('notifications')->value('id'),
            'status' => 'pending', 'attempts' => 0,
        ]);

        $this->app->instance(\App\Services\NotificationBroadcastRetry::class, $service);
        $this->artisan('creative:retry-notification-broadcasts')->expectsOutput('Sinyal dicoba ulang: 1')->assertSuccessful();
        $this->artisan('creative:retry-notification-broadcasts')->expectsOutput('Sinyal dicoba ulang: 0')->assertSuccessful();
        Event::assertDispatchedTimes(\App\Events\NotificationUpdated::class, 1);
        $this->assertDatabaseCount('notification_broadcast_failures', 0);
        $this->assertDatabaseCount('notification_recipients', 1);
    }

    public function test_realtime_cursor_suppresses_open_chat_but_keeps_unread_state(): void
    {
        $sender = $this->account('creative_designer');
        $recipient = $this->account('user');
        $path = '/api/notifications/realtime';
        $this->actingAs($recipient)->getJson($path)->assertJsonPath('popup', false)->assertJsonPath('cursor', 0);
        $chat = $this->actingAs($sender)->postJson('/api/messages/conversations', ['user_id' => $recipient->id])->json('id');
        $message = $this->postJson("/api/messages/conversations/$chat/messages", ['body' => 'Aktif', 'client_send_id' => 'active'])
            ->assertOk()->json('id');
        $this->actingAs($recipient);
        $cursor = $this->getJson($path.'?after=0&active_conversation='.$chat)->assertOk()
            ->assertJsonPath('popup', false)->assertJsonPath('unread_count', 1)->json('cursor');
        $this->getJson($path.'?after=0')->assertJsonPath('popup', true);
        $this->getJson($path.'?after='.$cursor)->assertJsonPath('popup', false);
        $this->postJson("/api/messages/conversations/$chat/read", ['message_id' => $message])->assertNoContent();
        $this->getJson('/api/messages/conversations')->assertJsonPath('data.0.unread_count', 0);
        $this->getJson($path.'?after='.$cursor)->assertJsonPath('unread_count', 1);
    }

    public function test_message_reference_requires_current_permission_to_open(): void
    {
        $reporter = $this->account('user');
        $other = $this->account('user');
        $sender = $this->account('creative_designer');
        $reviewer = $this->account('manager_creative_production');
        $this->actingAs($reporter);
        $ticket = $this->postJson('/api/support/tickets', [
            'client_request_id' => (string) \Illuminate\Support\Str::uuid(),
            'module_code' => 'home', 'summary' => 'Privat', 'description' => 'Data tiket.',
        ])->assertCreated()->json('id');
        $this->actingAs($sender);
        $chat = $this->postJson('/api/messages/conversations', ['user_id' => $reporter->id])->assertOk()->json('id');
        $path = "/api/messages/conversations/{$chat}/messages";
        $payload = ['body' => 'Lihat laporan.', 'client_send_id' => 'reference-test',
            'reference' => ['target_type' => 'support_ticket', 'target_id' => $ticket]];
        $this->postJson($path, $payload)->assertNotFound();
        $message = $this->actingAs($reporter)->postJson($path, $payload)
            ->assertOk()->assertJsonPath('has_reference', true)->json('id');
        $this->postJson($path, $payload)->assertOk()->assertJsonPath('id', $message);
        $this->postJson($path, ['body' => $payload['body'], 'client_send_id' => $payload['client_send_id']])->assertConflict();
        $reference = $path.'/'.$message.'/reference';
        $this->getJson($reference)->assertOk()->assertJsonPath('target_id', $ticket);
        $this->actingAs($sender)->getJson($path.'/'.$message)
            ->assertJsonPath('has_reference', true)->assertJsonMissingPath('target_id');
        $this->getJson($reference)->assertNotFound();
        $this->actingAs($other)->getJson($reference)->assertNotFound();
        $this->assertDatabaseCount('message_references', 1);

        $approval = DB::table('creative_approval_requests')->insertGetId([
            'user_id' => $reporter->id, 'pending_user_id' => $reporter->id,
            'department_id' => $sender->department_id, 'submitted_name' => 'Pemohon',
            'status' => 'pending', 'created_at' => now(),
        ]);
        $leadershipChat = $this->actingAs($reviewer)->postJson('/api/messages/conversations', [
            'user_id' => $reporter->id,
        ])->assertOk()->json('id');
        $approvalMessages = "/api/messages/conversations/{$leadershipChat}/messages";
        $message = $this->postJson($approvalMessages, [
            'body' => 'Lihat permohonan.', 'client_send_id' => 'approval-reference',
            'reference' => ['target_type' => 'creative_approval', 'target_id' => $approval],
        ])->assertOk()->json('id');
        $this->getJson($approvalMessages.'/'.$message.'/reference')->assertJsonPath('target_id', $approval);
        $this->actingAs($reporter)->getJson($approvalMessages.'/'.$message.'/reference')->assertNotFound();
    }

    public function test_notifications_private_channel_authorizes_only_owner(): void {
        config(['broadcasting.default' => 'pusher', 'broadcasting.connections.pusher.key' => 'k', 'broadcasting.connections.pusher.secret' => 's', 'broadcasting.connections.pusher.app_id' => 'i']);
        app(\Illuminate\Broadcasting\BroadcastManager::class)->forgetDrivers(); require base_path('routes/channels.php');
        $a = $this->account('user'); $b = $this->account('user');
        $data = ['socket_id' => '123.456', 'channel_name' => 'private-notifications.'.$a->id];
        $this->actingAs($a)->postJson('/broadcasting/auth', $data)->assertOk();
        $this->actingAs($b)->postJson('/broadcasting/auth', $data)->assertForbidden();
    }
}
