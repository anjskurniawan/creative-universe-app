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
        $creative = $role === 'creative_designer';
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
    public function test_notifications_private_channel_authorizes_only_owner(): void {
        config(['broadcasting.default' => 'pusher', 'broadcasting.connections.pusher.key' => 'k', 'broadcasting.connections.pusher.secret' => 's', 'broadcasting.connections.pusher.app_id' => 'i']);
        app(\Illuminate\Broadcasting\BroadcastManager::class)->forgetDrivers(); require base_path('routes/channels.php');
        $a = $this->account('user'); $b = $this->account('user');
        $data = ['socket_id' => '123.456', 'channel_name' => 'private-notifications.'.$a->id];
        $this->actingAs($a)->postJson('/broadcasting/auth', $data)->assertOk();
        $this->actingAs($b)->postJson('/broadcasting/auth', $data)->assertForbidden();
    }
}
