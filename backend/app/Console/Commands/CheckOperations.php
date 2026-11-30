<?php

namespace App\Console\Commands;

use App\Services\OperationalOverview;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class CheckOperations extends Command
{
    protected $signature = 'creative:check-operations {--scheduled : Tandai hasil sebagai pemeriksaan terjadwal}';

    protected $description = 'Periksa dan simpan status operasional Creative Universe';

    public function handle(OperationalOverview $overview): int
    {
        try {
            $result = $overview->run($this->option('scheduled') ? 'scheduled' : 'cli');
        } catch (Throwable) {
            Log::error('Pemeriksaan operasional tidak dapat disimpan.', ['source' => 'console']);
            $this->error('Pemeriksaan tidak dapat disimpan. Periksa koneksi dan migrasi database.');

            return self::FAILURE;
        }

        if ($result === null) {
            $this->warn('Pemeriksaan lain sedang berlangsung.');

            return self::SUCCESS;
        }

        $this->table(['Layanan', 'Status', 'Hasil'], collect($result['checks'])->map(
            fn (array $check, string $service) => [$service, $check['status'], $check['result_code']],
        )->values()->all());
        $this->info('Hasil tersimpan: '.$result['checked_at']);

        return self::SUCCESS;
    }
}