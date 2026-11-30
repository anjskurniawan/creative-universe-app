<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class PreviewOperationalCleanup extends Command
{
    protected $signature = 'creative:preview-cleanup {--days= : Umur dalam hari untuk simulasi}';

    protected $description = 'Hitung kandidat retensi operasional tanpa mengubah data';

    public function handle(): int
    {
        $days = filter_var($this->option('days'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 3650]]);
        if ($days === false) {
            $this->error('Isi --days dengan umur simulasi 1 sampai 3650 hari.');

            return self::INVALID;
        }
        $cutoff = now()->subDays($days);
        $broadcasts = DB::table('notification_broadcast_failures')
            ->whereIn('status', ['recovered', 'cancelled', 'exhausted'])->where('last_failed_at', '<', $cutoff)->count();
        $tickets = DB::table('support_tickets')->where('status', 'resolved')->where('resolved_at', '<', $cutoff);
        $ticketEvidence = DB::table('support_ticket_attachments')
            ->whereIn('ticket_id', (clone $tickets)->select('id'))->count();
        $ticketMessages = DB::table('messages')->whereIn('conversation_id', (clone $tickets)->select('conversation_id'));
        $ticketMedia = DB::table('message_attachments')->whereIn('message_id', (clone $ticketMessages)->select('id'))->count();
        $conversationSignals = DB::table('conversation_broadcasts')->where('status', 'exhausted')
            ->where('last_failed_at', '<', $cutoff)->count();
        $notifications = DB::table('notifications')
            ->where('created_at', '<', $cutoff)
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('notification_recipients')
                ->whereColumn('notification_recipients.notification_id', 'notifications.id')
                ->where(fn ($recipient) => $recipient->whereNull('read_at')->orWhere('read_at', '>=', $cutoff)))
            ->count();
        $failedJobs = Schema::hasTable('failed_jobs')
            ? DB::table('failed_jobs')->where('failed_at', '<', $cutoff)->count()
            : 'Tidak tersedia';

        $this->line('Simulasi retensi sebelum '.$cutoff->toIso8601String());
        $this->table(['Jenis data', 'Kandidat'], [
            ['Kegagalan sinyal yang sudah selesai', $broadcasts],
            ['Tiket selesai', $tickets->count()],
            ['Bukti dalam paket tiket selesai', $ticketEvidence],
            ['Pesan dalam paket tiket selesai', $ticketMessages->count()],
            ['Lampiran pesan dalam paket tiket selesai', $ticketMedia],
            ['Sinyal percakapan yang habis dicoba ulang', $conversationSignals],
            ['Notifikasi lama tanpa penerima belum baca atau baru membaca', $notifications],
            ['Audit autentikasi', DB::table('auth_audit_events')->where('created_at', '<', $cutoff)->count()],
            ['Audit akses akun', DB::table('account_access_events')->where('created_at', '<', $cutoff)->count()],
            ['Audit pengelolaan akun', DB::table('account_admin_events')->where('created_at', '<', $cutoff)->count()],
            ['Audit tindakan operasional selesai', DB::table('operational_audit_events')->whereIn('status', ['succeeded', 'failed', 'blocked'])
                ->where('completed_at', '<', $cutoff)->count()],
            ['Berkas privat lama tanpa referensi', $this->unreferencedFiles($cutoff->timestamp)],
            ['Job gagal', $failedJobs],
        ]);
        $this->info('Mode simulasi. Data tetap tersimpan.');

        return self::SUCCESS;
    }

    private function unreferencedFiles(int $cutoff): int|string
    {
        $disk = Storage::disk('local');
        $count = 0;
        try {
            foreach ([
                'profile-photos' => ['users', 'profile_picture_key'],
                'messages' => ['message_attachments', 'storage_key'],
                'support-tickets' => ['support_ticket_attachments', 'storage_key'],
            ] as $folder => [$table, $column]) {
                $entries = $disk->getDriver()->listContents($folder, false);
                foreach ($entries as $entry) {
                    if ($entry->isFile() && $entry->lastModified() !== null && $entry->lastModified() < $cutoff
                        && ! DB::table($table)->where($column, $entry->path())->exists()) {
                        $count++;
                    }
                }
            }
        } catch (\League\Flysystem\FilesystemException) {
            return 'Tidak tersedia';
        }

        return $count;
    }
}
