<?php

namespace Tests\Feature;

use App\Events\NotificationUpdated;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class SupportTicketTest extends TestCase
{
    use RefreshDatabase;

    private const PATH = '/api/support/tickets';

    public function test_reporter_and_shared_queue_have_different_access_to_the_same_ticket(): void
    {
        $reporter = $this->account('user');
        $stranger = $this->account('user');
        $admin = $this->account('admin');
        $manager = $this->account('manager_creative_production');
        $supervisor = $this->account('spv_creative_designer');
        $this->getJson(self::PATH)->assertUnauthorized();

        $this->actingAs($reporter);
        $this->postJson(self::PATH, [])->assertUnprocessable();
        $payload = $this->payload();
        $ticket = $this->postJson(self::PATH, $payload)->assertCreated()->assertJsonPath('status', 'open')->json('id');
        $url = self::PATH.'/'.$ticket;
        $this->postJson(self::PATH, $payload)->assertOk()->assertJsonPath('id', $ticket);
        $this->postJson(self::PATH, array_replace($payload, ['summary' => 'Berbeda']))->assertConflict();
        $this->getJson(self::PATH)->assertJsonPath('tickets.data.0.id', $ticket)->assertJsonPath('can_handle', false);
        $this->getJson(self::PATH.'?scope=queue')->assertForbidden();
        $this->getJson(self::PATH.'?scope=assigned')->assertForbidden();
        $this->postJson($url.'/claim')->assertForbidden();
        $this->actingAs($stranger)->getJson($url)->assertNotFound();
        $this->getJson(self::PATH)->assertJsonCount(0, 'tickets.data');
        foreach ([$admin, $manager, $supervisor] as $handler) {
            $this->actingAs($handler)->getJson(self::PATH.'?scope=queue&status=open')
                ->assertOk()->assertJsonPath('tickets.data.0.id', $ticket)->assertJsonPath('can_handle', true);
        }

        $chat = $this->actingAs($manager)->postJson($url.'/claim')->assertOk()->json('conversation_id');
        $this->postJson($url.'/claim')->assertOk()->assertJsonPath('conversation_id', $chat);
        $this->getJson(self::PATH.'?scope=assigned&search=%23'.$ticket)
            ->assertOk()->assertJsonPath('tickets.data.0.id', $ticket);
        $this->getJson(self::PATH.'?scope=assigned&search=Akun')
            ->assertOk()->assertJsonCount(1, 'tickets.data');
        $this->getJson(self::PATH.'?scope=assigned&search=%25')
            ->assertOk()->assertJsonCount(0, 'tickets.data');
        $this->actingAs($supervisor)->postJson($url.'/claim')->assertConflict();
        $this->getJson($url)->assertJsonPath('assignee_user_id', $manager->id)->assertJsonPath('conversation_id', null);
        $this->getJson("/api/messages/conversations/{$chat}/messages")->assertNotFound();
        $this->assertDatabaseCount('support_tickets', 1);
        $this->assertDatabaseCount('support_ticket_events', 2);
        $this->assertDatabaseCount('conversations', 1);
        $this->assertDatabaseCount('conversation_members', 2);
        DB::table('user_roles')->where('user_id', $manager->id)->update(['ended_at' => now()]);
        $this->actingAs($manager)->getJson($url)->assertNotFound();
        $this->getJson("/api/messages/conversations/{$chat}/messages")->assertNotFound();
        $this->getJson('/api/messages/conversations')->assertJsonCount(0, 'data');
    }

    public function test_ticket_chat_notifications_and_completion_use_the_same_ticket(): void
    {
        Event::fake([NotificationUpdated::class]);
        $reporter = $this->account('admin');
        $assignee = $this->account('admin');
        $other = $this->account('spv_creative_designer');
        $ticket = $this->actingAs($reporter)->postJson(self::PATH, $this->payload())->json('id');
        $url = self::PATH.'/'.$ticket;
        $this->postJson($url.'/claim')->assertForbidden();
        $chat = $this->actingAs($assignee)->postJson($url.'/claim')->assertOk()->json('conversation_id');
        $this->actingAs($other)->postJson($url.'/transitions', [
            'action' => 'resolve', 'note' => 'Bukan penanggung jawab.', 'client_request_id' => (string) \Illuminate\Support\Str::uuid(),
        ])->assertForbidden();

        $this->actingAs($assignee)->postJson($url.'/transitions', ['action' => 'request_information', 'client_request_id' => (string) \Illuminate\Support\Str::uuid()])
            ->assertUnprocessable();
        $waiting = ['action' => 'request_information', 'note' => 'Kirim waktu kejadian.', 'client_request_id' => (string) \Illuminate\Support\Str::uuid()];
        $this->postJson($url.'/transitions', $waiting)->assertOk()->assertJsonPath('status', 'waiting_for_information');
        $this->postJson($url.'/transitions', $waiting)->assertOk();
        $this->actingAs($reporter)->getJson($url)->assertJsonPath('events.2.note', $waiting['note']);
        $notification = $this->getJson('/api/notifications')->assertOk()->json('notifications.data.0.id');
        $this->postJson('/api/notifications/'.$notification.'/open')->assertOk()->assertJsonPath('target_type', 'support_ticket')
            ->assertJsonPath('target_id', (string) $ticket);
        $messages = "/api/messages/conversations/{$chat}/messages";
        $this->postJson($messages, ['body' => 'Pukul 10.00.', 'client_send_id' => 'support-reply'])->assertOk();
        $this->getJson('/api/messages/conversations')->assertJsonPath('data.0.support_ticket_id', $ticket);
        $this->actingAs($assignee)->postJson($url.'/transitions', ['action' => 'resume', 'client_request_id' => (string) \Illuminate\Support\Str::uuid()])
            ->assertOk()->assertJsonPath('status', 'in_progress');
        $this->postJson($url.'/transitions', $waiting)->assertOk()->assertJsonPath('status', 'in_progress');
        $done = ['action' => 'resolve', 'note' => 'Akses sudah pulih.', 'client_request_id' => (string) \Illuminate\Support\Str::uuid()];
        $this->postJson($url.'/transitions', $done)->assertOk()->assertJsonPath('status', 'resolved');
        $this->postJson($url.'/transitions', $done)->assertOk();

        $this->actingAs($reporter)->getJson($messages)->assertOk()->assertJsonPath('conversation_status', 'archived')
            ->assertJsonPath('data.0.body', 'Pukul 10.00.');
        $this->postJson($messages, ['body' => 'Tambahan.', 'client_send_id' => 'late-reply'])->assertConflict();
        $this->getJson($url)->assertJsonPath('events.4.note', $done['note']);
        $this->assertDatabaseCount('support_ticket_events', 5);
        $this->assertDatabaseCount('messages', 1);
        Event::assertDispatchedTimes(NotificationUpdated::class, 5);
    }

    public function test_failed_conversation_creation_leaves_ticket_available_to_claim(): void
    {
        $reporter = $this->account('user');
        $assignee = $this->account('manager_creative_production');
        $ticket = $this->actingAs($reporter)->postJson(self::PATH, $this->payload())->json('id');
        $url = self::PATH.'/'.$ticket;
        DB::unprepared("CREATE TRIGGER reject_support_chat BEFORE INSERT ON conversations BEGIN SELECT RAISE(ABORT, 'chat unavailable'); END");
        try {
            $this->actingAs($assignee)->postJson($url.'/claim')->assertServerError();
            $this->getJson($url)->assertJsonPath('status', 'open')->assertJsonPath('assignee_user_id', null)
                ->assertJsonPath('conversation_id', null)->assertJsonCount(1, 'events');
        } finally {
            DB::unprepared('DROP TRIGGER reject_support_chat');
        }
        $this->postJson($url.'/claim')->assertOk();
        $this->assertDatabaseCount('conversations', 1);
    }

    public function test_handoff_and_reopen_keep_one_chat_and_current_participant(): void
    {
        $reporter = $this->account('user');
        $first = $this->account('manager_creative_production');
        $next = $this->account('spv_creative_designer');
        $admin = $this->account('admin');
        $id = $this->actingAs($reporter)->postJson(self::PATH, $this->payload())->assertCreated()->json('id');
        $url = self::PATH.'/'.$id;
        $chat = $this->actingAs($first)->postJson($url.'/claim')->assertOk()->json('conversation_id');
        $messages = "/api/messages/conversations/{$chat}/messages";
        $payload = [
            'action' => 'request_transfer', 'note' => 'Petugas berhalangan.',
            'handoff_summary' => 'Permintaan sudah ditinjau.',
            'client_request_id' => (string) \Illuminate\Support\Str::uuid(),
        ];
        $this->postJson($url.'/handoffs', $payload)->assertOk();
        $this->postJson($url.'/handoffs', $payload)->assertOk();
        $this->getJson(self::PATH.'?scope=queue&attention=transfer_requested')->assertOk()->assertJsonPath('tickets.total', 1);
        $this->getJson('/api/creative-leadership/dashboard')->assertOk()->assertJsonPath('support_attention.transfer_requested', 1);
        $transfer = array_replace($payload, [
            'action' => 'transfer', 'assignee_user_id' => $next->id,
            'client_request_id' => (string) \Illuminate\Support\Str::uuid(),
        ]);
        $this->postJson($url.'/handoffs', $transfer)->assertForbidden();
        DB::table('users')->where('id', $first->id)->update(['access_status' => 'suspended']);
        $this->actingAs($admin)->postJson($url.'/handoffs', $transfer)->assertOk();
        $this->postJson($url.'/handoffs', $transfer)->assertOk();
        $this->getJson($url)->assertJsonPath('assignee_user_id', $next->id)
            ->assertJsonPath('transfer_requested_at', null)->assertJsonPath('events.3.handoff_action', 'transfer');
        DB::table('users')->where('id', $first->id)->update(['access_status' => 'active']);
        $this->actingAs($first->fresh())->getJson($messages)->assertNotFound();
        $this->actingAs($next)->postJson($messages, ['body' => 'Saya lanjutkan.', 'client_send_id' => 'handoff-message'])
            ->assertOk();
        $this->postJson($url.'/transitions', ['action' => 'resolve', 'note' => 'Selesai.',
            'client_request_id' => (string) \Illuminate\Support\Str::uuid()])->assertOk();
        $reopen = array_replace($transfer, ['action' => 'reopen', 'client_request_id' => (string) \Illuminate\Support\Str::uuid()]);
        $this->actingAs($admin)->postJson($url.'/handoffs', $reopen)->assertOk()->assertJsonPath('status', 'in_progress');
        $this->postJson($url.'/handoffs', $reopen)->assertOk();

        $this->getJson(self::PATH.'?scope=queue&attention=reopened')->assertOk()->assertJsonPath('tickets.total', 1);
        $this->getJson(self::PATH.'?scope=queue&attention=transfer_requested')->assertOk()->assertJsonPath('tickets.total', 0);

        $this->actingAs($reporter)->getJson($url)->assertJsonPath('conversation_id', $chat)
            ->assertJsonMissingPath('events.3.handoff_summary')->assertJsonPath('events.3.note', null)
            ->assertJsonCount(6, 'events');
        $this->getJson($messages)->assertJsonPath('conversation_status', 'active')->assertJsonCount(1, 'data');
        $this->getJson('/api/messages/conversations')->assertJsonCount(1, 'data');
        $this->assertDatabaseCount('conversations', 1);
    }

    public function test_report_attachment_is_private_and_idempotent(): void
    {
        $disk = \Illuminate\Support\Facades\Storage::fake('local');
        $reporter = $this->account('user');
        $stranger = $this->account('user');
        $handler = $this->account('spv_creative_designer');
        $payload = $this->payload();
        $file = fn (string $contents) => ['attachment' => \Illuminate\Http\UploadedFile::fake()
            ->createWithContent('bukti.txt', $contents)];
        $this->actingAs($reporter);
        $id = $this->post(self::PATH, $payload + $file('Bukti awal'), ['Accept' => 'application/json'])
            ->assertCreated()->json('id');
        $url = self::PATH.'/'.$id;
        $this->post(self::PATH, $payload + $file('Bukti awal'), ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('id', $id);
        $this->post(self::PATH, $payload + $file('Bukti berubah'), ['Accept' => 'application/json'])
            ->assertConflict();
        $this->postJson(self::PATH, $payload)->assertConflict();
        $this->getJson($url)->assertJsonPath('attachment.file_name', 'bukti.txt')
            ->assertJsonMissingPath('attachment.storage_key')->assertJsonMissingPath('attachment.sha256');
        $this->get($url.'/attachment')->assertDownload('bukti.txt')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($stranger)->getJson($url.'/attachment')->assertNotFound();
        $this->actingAs($handler)->get($url.'/attachment')->assertDownload('bukti.txt');
        $this->assertDatabaseCount('support_tickets', 1);
        $this->assertDatabaseCount('support_ticket_attachments', 1);
        $this->assertCount(1, $disk->allFiles('support-tickets'));
    }

    public function test_ticket_object_reference_rechecks_conversation_access(): void
    {
        $handler = $this->account('admin');
        $reporter = $this->account('admin');
        $observer = $this->account('spv_creative_designer');
        $original = $this->actingAs($reporter)->postJson(self::PATH, $this->payload())->assertCreated()->json('id');
        $chat = $this->actingAs($handler)->postJson(self::PATH.'/'.$original.'/claim')->assertOk()->json('conversation_id');
        $payload = $this->payload() + ['object_type' => 'conversation', 'object_id' => $chat];
        $this->actingAs($observer)->postJson(self::PATH, $payload)->assertNotFound();
        $this->assertDatabaseCount('support_tickets', 1);
        $id = $this->actingAs($reporter)->postJson(self::PATH, $payload)->assertCreated()->json('id');
        $path = self::PATH.'/'.$id;
        $this->getJson($path.'/object')->assertOk()->assertJsonPath('id', $chat);
        $this->actingAs($observer)->getJson($path)->assertOk()->assertJsonPath('object_reference.available', false)
            ->assertJsonMissingPath('object_id');
        $this->getJson($path.'/object')->assertExactJson(['available' => false]);
        DB::table('conversation_members')->where('conversation_id', $chat)->where('user_id', $reporter->id)->update(['left_at' => now()]);
        $this->actingAs($reporter)->getJson($path.'/object')->assertExactJson(['available' => false]);
    }

    public function test_reply_filter_tracks_only_reporter_messages_after_latest_information_request(): void
    {
        $reporter = $this->account('user');
        $handler = $this->account('manager_creative_production');
        $id = $this->actingAs($reporter)->postJson(self::PATH, $this->payload())->assertCreated()->json('id');
        $path = self::PATH.'/'.$id;
        $chat = $this->actingAs($handler)->postJson($path.'/claim')->assertOk()->json('conversation_id');
        $messagePath = "/api/messages/conversations/{$chat}/messages";
        $this->actingAs($reporter)->postJson($messagePath, ['body' => 'Pesan awal.', 'client_send_id' => 'before'])->assertOk();
        $this->actingAs($handler)->postJson($path.'/transitions', [
            'action' => 'request_information', 'note' => 'Mohon rinciannya.',
            'client_request_id' => (string) \Illuminate\Support\Str::uuid(),
        ])->assertOk();
        $this->postJson($messagePath, ['body' => 'Petugas menambahkan pesan.', 'client_send_id' => 'staff'])->assertOk();
        $this->getJson(self::PATH.'?scope=assigned&attention=waiting_for_reporter')
            ->assertOk()->assertJsonPath('tickets.data.0.information_state', 'waiting_for_reporter');
        $this->actingAs($reporter)->postJson($messagePath, ['body' => 'Rincian.', 'client_send_id' => 'after'])->assertOk();
        $this->actingAs($handler)->getJson(self::PATH.'?scope=assigned&attention=waiting_for_reporter')
            ->assertOk()->assertJsonPath('tickets.total', 0);
        $this->getJson(self::PATH.'?scope=assigned&attention=reporter_replied')
            ->assertOk()->assertJsonPath('tickets.data.0.information_state', 'reporter_replied');
        $this->getJson($path)->assertOk()->assertJsonPath('information_state', 'reporter_replied');
    }

    public function test_guides_are_searchable_and_status_is_public_during_maintenance(): void
    {
        $this->getJson('/api/support/guides')->assertUnauthorized();
        $reporter = $this->account('user');
        $this->actingAs($reporter)->getJson('/api/support/guides?search=onboarding')->assertOk()
            ->assertJsonCount(1, 'guides')->assertJsonPath('guides.0.code', 'onboarding');
        $maintenance = \Mockery::mock(\Illuminate\Contracts\Foundation\MaintenanceMode::class);
        $maintenance->shouldReceive('active')->andReturn(true);
        $maintenance->shouldReceive('data')->andReturn(['time' => time()]);
        $this->app->instance(\Illuminate\Contracts\Foundation\MaintenanceMode::class, $maintenance);
        $this->getJson('/api/support/status')->assertOk()->assertJsonPath('status', 'maintenance');
        $this->getJson(self::PATH)->assertServiceUnavailable();
    }

    private function account(string $role): User
    {
        $department = DB::table('departments')->where('code', 'creative')->value('id');
        $user = User::factory()->create(['department_id' => $department]);
        DB::table('onboarding_states')->insert(['user_id' => $user->id, 'status' => 'completed', 'submitted_at' => now(), 'completed_at' => now()]);
        DB::table('user_roles')->insert([
            'user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', $role)->value('id'),
            'assigned_at' => now(),
        ]);

        return $user;
    }

    private function payload(): array
    {
        return [
            'client_request_id' => (string) \Illuminate\Support\Str::uuid(),
            'module_code' => 'account-settings',
            'summary' => 'Akun gagal diubah',
            'description' => 'Perubahan tidak tersimpan.',
        ];
    }
}
