<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\LocalDatabaseBackup;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class LocalDatabaseBackupTest extends TestCase
{
    public function test_package_restores_private_files_and_rejects_missing_or_modified_bytes(): void
    {
        $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'creative-backup-'.Str::uuid();
        mkdir($root, 0700);
        $source = $root.'/source.sqlite';
        touch($source);
        config([
            'database.connections.sqlite.database' => $source,
            'operations.backup_directory' => $root.'/backups',
            'operations.backup_manifest' => $root.'/status.json',
            'filesystems.disks.local.root' => $root.'/source-files',
        ]);
        DB::purge('sqlite');
        Storage::forgetDisk('local');

        try {
            $this->artisan('migrate', ['--force' => true])->assertSuccessful();
            $admin = User::factory()->create(['profile_picture_key' => 'profile-photos/photo.png']);
            $outsider = User::factory()->create();
            DB::table('auth_identities')->insert([
                'user_id' => $admin->id, 'provider' => 'local', 'provider_subject' => 'backup-fixture',
                'username' => 'backup-fixture', 'password_hash' => Hash::make('fixture-pass'),
            ]);
            DB::table('user_roles')->insert([
                'user_id' => $admin->id, 'role_id' => DB::table('roles')->where('code', 'admin')->value('id'),
                'assigned_at' => now(),
            ]);
            $conversation = DB::table('conversations')->insertGetId(['kind' => 'direct', 'status' => 'active', 'created_at' => now()]);
            DB::table('conversation_members')->insert([
                'conversation_id' => $conversation, 'user_id' => $admin->id, 'joined_at' => now(),
            ]);
            $message = DB::table('messages')->insertGetId([
                'conversation_id' => $conversation, 'sender_user_id' => $admin->id, 'body' => '',
                'kind' => 'attachment', 'client_send_id' => 'fixture', 'sent_at' => now(),
            ]);
            $attachment = DB::table('message_attachments')->insertGetId([
                'message_id' => $message, 'kind' => 'document', 'file_name' => 'chat.txt', 'mime_type' => 'text/plain',
                'size_bytes' => 3, 'storage_key' => 'messages/chat.txt', 'sha256' => hash('sha256', 'abc'),
            ]);
            $ticket = DB::table('support_tickets')->insertGetId([
                'reporter_user_id' => $admin->id, 'client_request_id' => (string) Str::uuid(),
                'module_code' => 'home', 'summary' => 'Fixture', 'description' => 'Context',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('support_ticket_attachments')->insert([
                'ticket_id' => $ticket, 'file_name' => 'evidence.txt', 'storage_key' => 'support-tickets/evidence.txt',
                'mime_type' => 'text/plain', 'size_bytes' => 3, 'sha256' => hash('sha256', '123'),
            ]);
            $disk = Storage::disk('local');
            $disk->put('profile-photos/photo.png', 'fixture photo');
            $disk->put('messages/chat.txt', 'abc');
            $service = app(LocalDatabaseBackup::class);
            try {
                $service->run();
                $this->fail('Backup seharusnya menolak berkas bukti yang hilang.');
            } catch (\RuntimeException $failure) {
                $this->assertStringContainsString('tidak ditemukan', $failure->getMessage());
            }
            $this->assertSame('failed', json_decode(file_get_contents($root.'/status.json'), true)['status']);

            $disk->put('support-tickets/evidence.txt', '123');
            $result = $service->run();
            $this->assertSame('database_and_files', $result['scope']);
            $this->assertSame('success', $result['restore_status']);
            $this->assertSame(3, $result['files']);
            $restored = $service->restore($result['backup_id']);

            DB::purge('sqlite');
            config(['database.connections.sqlite.database' => $restored.'/database.sqlite', 'filesystems.disks.local.root' => $restored.'/files']);
            Storage::forgetDisk('local');
            $chatPath = "/api/messages/conversations/$conversation/attachments/$attachment";
            $ticketPath = "/api/support/tickets/$ticket/attachment";
            $this->actingAs($admin)->get('/api/auth/account/photo')->assertOk()->assertStreamedContent('fixture photo');
            $this->get($chatPath)->assertOk()->assertStreamedContent('abc');
            $this->get($ticketPath)->assertOk()->assertStreamedContent('123');
            $this->actingAs($outsider)->getJson($chatPath)->assertNotFound();
            $this->getJson($ticketPath)->assertNotFound();
            $this->getJson('/api/auth/account/photo')->assertNotFound();

            file_put_contents($root.'/backups/'.$result['backup_id'].'/files/messages/chat.txt', 'changed');
            $this->expectExceptionMessage('Checksum berkas hasil restore tidak cocok.');
            $service->restore($result['backup_id']);
        } finally {
            DB::purge('sqlite');
            Storage::forgetDisk('local');
            (new Filesystem())->deleteDirectory($root);
        }
    }
}
