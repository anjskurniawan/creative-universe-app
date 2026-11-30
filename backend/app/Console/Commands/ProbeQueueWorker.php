<?php

namespace App\Console\Commands;

use App\Jobs\RecordQueueWorkerProbe;
use Illuminate\Console\Command;

class ProbeQueueWorker extends Command
{
    protected $signature = 'creative:probe-queue-worker';

    protected $description = 'Antrekan job kecil untuk memeriksa bahwa worker benar-benar mengambil pekerjaan';

    public function handle(): int
    {
        $connection = config('queue.default');
        $settings = config('queue.connections.'.$connection, []);
        if (! in_array($settings['driver'] ?? null, ['database', 'redis', 'sqs', 'beanstalkd'], true)
            || ! is_string($settings['queue'] ?? null) || $settings['queue'] === '') {
            $this->info('Driver atau nama antrean persisten tidak tersedia untuk uji worker.');

            return self::SUCCESS;
        }

        RecordQueueWorkerProbe::dispatch($connection, $settings['queue']);
        $this->info('Permintaan uji worker diajukan.');

        return self::SUCCESS;
    }
}
