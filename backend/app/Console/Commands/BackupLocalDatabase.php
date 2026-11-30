<?php

namespace App\Console\Commands;

use App\Services\LocalDatabaseBackup;
use Illuminate\Console\Command;
use RuntimeException;
use Throwable;

class BackupLocalDatabase extends Command
{
    protected $signature = 'creative:backup-local-database {--restore= : ID paket untuk diuji ke direktori terisolasi}';

    protected $description = 'Backup SQLite dan berkas privat dengan verifikasi restore terisolasi';

    public function handle(LocalDatabaseBackup $backup): int
    {
        try {
            if ($this->option('restore') !== null) {
                $path = $backup->restore($this->option('restore'));
                $this->info('Restore terisolasi lulus: '.$path);

                return self::SUCCESS;
            }
            $result = $backup->run();
        } catch (Throwable $failure) {
            if ($failure instanceof RuntimeException) {
                $this->error($failure->getMessage());
            } else {
                report($failure);
                $this->error('Backup atau uji restore gagal.');
            }
            return self::FAILURE;
        }

        $this->info('Backup: '.$result['backup_id'].' · berkas privat: '.$result['files']);
        $this->info('Uji restore lulus: '.$result['restore_tested_at']);

        return self::SUCCESS;
    }
}
