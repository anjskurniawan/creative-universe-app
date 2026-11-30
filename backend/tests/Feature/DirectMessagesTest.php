<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DirectMessagesTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role): User
    {
        $creative = $role === 'creative_designer';
        $department = $creative ? DB::table('departments')->where('code', 'creative')->value('id') : DB::table('departments')->insertGetId(['code' => uniqid('other'), 'name' => 'Lainnya']);
        $user = User::factory()->create(['department_id' => $department]);
        DB::table('onboarding_states')->insert(['user_id' => $user->id, 'status' => 'completed', 'submitted_at' => now(), 'completed_at' => now()]);
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', $role)->value('id'), 'assigned_at' => now()]);
        return $user;
    }

    public function test_unread_and_personal_archive_and_muting(): void
    {
        $creative = $this->account('creative_designer');
        $user = $this->account('user');
        $stranger = $this->account('user');
        $this->actingAs($creative);
        $id = $this->postJson('/api/messages/conversations', ['user_id' => $user->id])->json('id');
        $url = "/api/messages/conversations/{$id}";
        $first = $this->postJson($url.'/messages', ['body' => 'Pesan', 'client_send_id' => 'u1'])->json('id');
        $this->actingAs($user)->getJson('/api/messages/conversations')->assertJsonPath('data.0.unread_count', 1);
        $this->postJson($url.'/read', ['message_id' => $first])->assertNoContent();
        $this->getJson('/api/messages/conversations')->assertJsonPath('data.0.unread_count', 0);
        $this->patchJson($url.'/preferences', ['is_archived' => true, 'is_muted' => true])->assertOk();
        $this->getJson('/api/messages/conversations')->assertJsonCount(0, 'data');
        $this->getJson('/api/messages/conversations?archived=1')->assertJsonPath('data.0.is_muted', 1);
        $this->actingAs($stranger)->postJson($url.'/read', ['message_id' => $first])->assertNotFound();
        $this->patchJson($url.'/preferences', ['is_archived' => false])->assertNotFound();
        $this->actingAs($creative)->postJson($url.'/messages', ['body' => 'Baru', 'client_send_id' => 'u2'])->assertOk();
        $this->actingAs($user)->getJson('/api/messages/conversations')->assertJsonPath('data.0.unread_count', 1)->assertJsonPath('data.0.is_muted', 1);
        $this->postJson($url.'/read', ['message_id' => 999999])->assertUnprocessable();
    }

    public function test_private_attachment_upload_download_and_retry(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $creative = $this->account('creative_designer');
        $user = $this->account('user');
        $stranger = $this->account('user');
        $this->actingAs($creative);
        $id = $this->postJson('/api/messages/conversations', ['user_id' => $user->id])->json('id');
        $url = "/api/messages/conversations/{$id}";
        $make = fn () => \Illuminate\Http\UploadedFile::fake()->createWithContent('catatan.txt', 'isi file');
        $result = $this->postJson($url.'/attachments', ['file' => $make(), 'client_send_id' => 'file-1'])->assertOk();
        $message = $result->json('id'); $attachment = $result->json('attachments.0.id');
        $this->postJson($url.'/attachments', ['file' => $make(), 'client_send_id' => 'file-1'])->assertOk()->assertJsonPath('id', $message);
        $this->assertDatabaseCount('messages', 1); $this->assertDatabaseCount('message_attachments', 1);
        $this->actingAs($stranger)->getJson($url.'/attachments/'.$attachment)->assertNotFound();
        $this->getJson($url.'/media')->assertNotFound();
        $this->actingAs($user)->get($url.'/attachments/'.$attachment)->assertOk()->assertDownload('catatan.txt');
        $this->getJson($url.'/media')->assertJsonPath('data.0.file_name', 'catatan.txt');
        $this->getJson($url.'/messages')->assertJsonPath('data.0.attachments.0.id', $attachment)->assertJsonMissingPath('data.0.attachments.0.storage_key');
    }

    public function test_message_broadcasts_only_after_first_successful_save(): void
    {
        \Illuminate\Support\Facades\Event::fake([\App\Events\ConversationUpdated::class]);
        $creative = $this->account('creative_designer');
        $user = $this->account('user');
        $this->actingAs($creative);
        $id = $this->postJson('/api/messages/conversations', ['user_id' => $user->id])->json('id');
        $payload = ['body' => 'Halo', 'client_send_id' => 'same-request'];
        $this->postJson("/api/messages/conversations/{$id}/messages", $payload)->assertOk();
        $this->postJson("/api/messages/conversations/{$id}/messages", $payload)->assertOk();
        \Illuminate\Support\Facades\Event::assertDispatchedTimes(\App\Events\ConversationUpdated::class, 1);
        \Illuminate\Support\Facades\Event::assertDispatched(\App\Events\ConversationUpdated::class, function ($event) use ($id) {
            return $event->conversationId === $id && $event->broadcastWith() === [];
        });
    }

    public function test_conversation_signal_survives_an_interrupted_first_delivery_without_duplicating_messages(): void
    {
        $creative = $this->account('creative_designer');
        $user = $this->account('user');
        \Illuminate\Support\Facades\Event::fake([\App\Events\ConversationUpdated::class]);
        $service = app(\App\Services\ConversationBroadcasts::class);
        $interrupted = \Mockery::mock(\App\Services\ConversationBroadcasts::class)->makePartial();
        $interrupted->shouldReceive('deliver')->once()->andReturn(false);
        $this->app->instance(\App\Services\ConversationBroadcasts::class, $interrupted);

        $chat = $this->actingAs($creative)->postJson('/api/messages/conversations', ['user_id' => $user->id])->json('id');
        $path = "/api/messages/conversations/$chat/messages";
        $payload = ['body' => 'Sinyal tertunda.', 'client_send_id' => 'outbox-fixture'];
        $id = $this->postJson($path, $payload)->assertOk()->json('id');
        $this->postJson($path, $payload)->assertOk()->assertJsonPath('id', $id);
        $this->assertDatabaseHas('conversation_broadcasts', ['message_id' => $id, 'attempts' => 0, 'status' => 'pending']);
        \Illuminate\Support\Facades\Event::assertNotDispatched(\App\Events\ConversationUpdated::class);

        $this->app->instance(\App\Services\ConversationBroadcasts::class, $service);
        $this->artisan('creative:retry-notification-broadcasts')->expectsOutput('Sinyal dicoba ulang: 1')->assertSuccessful();
        $this->artisan('creative:retry-notification-broadcasts')->expectsOutput('Sinyal dicoba ulang: 0')->assertSuccessful();
        \Illuminate\Support\Facades\Event::assertDispatchedTimes(\App\Events\ConversationUpdated::class, 1);
        $this->assertDatabaseCount('messages', 1);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseCount('conversation_broadcasts', 0);
    }

    public function test_private_channel_authorization_requires_membership(): void
    {
        config(['broadcasting.default' => 'pusher', 'broadcasting.connections.pusher.key' => 'test-key',
            'broadcasting.connections.pusher.secret' => 'test-secret', 'broadcasting.connections.pusher.app_id' => 'test-id']);
        app(\Illuminate\Broadcasting\BroadcastManager::class)->forgetDrivers();
        require base_path('routes/channels.php');
        $creative = $this->account('creative_designer');
        $user = $this->account('user');
        $stranger = $this->account('user');
        $this->actingAs($creative);
        $id = $this->postJson('/api/messages/conversations', ['user_id' => $user->id])->json('id');
        $data = ['socket_id' => '123.456', 'channel_name' => 'private-conversation.'.$id];
        $this->postJson('/broadcasting/auth', $data)->assertOk()->assertJsonStructure(['auth']);
        $this->actingAs($user)->postJson('/broadcasting/auth', $data)->assertOk();
        $this->actingAs($stranger)->postJson('/broadcasting/auth', $data)->assertForbidden();
    }

    public function test_polling_returns_only_new_messages_in_order_and_checks_access(): void
    {
        $creative = $this->account('creative_designer');
        $user = $this->account('user');
        $stranger = $this->account('user');
        $this->actingAs($creative);
        $id = $this->postJson('/api/messages/conversations', ['user_id' => $user->id])->json('id');
        $url = "/api/messages/conversations/{$id}/messages";
        $first = $this->postJson($url, ['body' => 'Pertama', 'client_send_id' => 'one'])->json('id');
        $second = $this->postJson($url, ['body' => 'Kedua', 'client_send_id' => 'two'])->json('id');
        $this->getJson($url.'?after_id='.$first)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $second);
        $this->getJson($url.'?after_id='.$second)->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($url.'?after_id=-1')->assertUnprocessable();
        $this->actingAs($stranger)->getJson($url.'?after_id=0')->assertNotFound();
    }

    public function test_direct_conversation_access_and_retry(): void
    {
        $creative = $this->account('creative_designer');
        $user = $this->account('user');
        $stranger = $this->account('user');
        $this->actingAs($user)->postJson('/api/messages/conversations', ['user_id' => $creative->id])->assertForbidden();
        $this->postJson('/api/messages/conversations', ['user_id' => $stranger->id])->assertForbidden();
        $this->actingAs($creative);
        $id = $this->postJson('/api/messages/conversations', ['user_id' => $user->id])->assertOk()->json('id');
        $this->postJson('/api/messages/conversations', ['user_id' => $user->id])->assertJsonPath('id', $id);
        $url = "/api/messages/conversations/{$id}/messages";
        $payload = ['body' => 'Halo', 'client_send_id' => 'test-1'];
        $first = $this->postJson($url, $payload)->assertOk()->json('id');
        $this->postJson($url, $payload)->assertOk()->assertJsonPath('id', $first);
        $this->postJson($url, ['body' => 'Berbeda', 'client_send_id' => 'test-1'])->assertStatus(409);
        $this->postJson($url, ['body' => ' ', 'client_send_id' => 'test-2'])->assertUnprocessable();
        $this->actingAs($stranger)->getJson($url)->assertNotFound();
        $this->postJson($url, ['body' => 'Tidak boleh', 'client_send_id' => 'test-3'])->assertNotFound();
        $this->actingAs($user)->getJson($url)->assertOk()->assertJsonPath('data.0.body', 'Halo');
        $this->postJson($url, ['body' => 'Balasan', 'client_send_id' => 'test-4'])->assertOk();
        $this->assertDatabaseCount('messages', 2);
        DB::table('user_roles')->where('user_id', $creative->id)->update(['ended_at' => now()]);
        $this->postJson($url, ['body' => 'Akses berubah', 'client_send_id' => 'test-5'])->assertForbidden();
    }
}
