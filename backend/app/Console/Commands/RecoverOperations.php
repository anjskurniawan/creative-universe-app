<?php

namespace App\Console\Commands;

use App\Services\OperationalActions;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

class RecoverOperations extends Command
{
    protected $signature = 'creative:recover-operations {target : maintenance atau local-login}';

    protected $description = 'Pulihkan maintenance dashboard atau login Admin lokal dari shell operator lokal';

    public function handle(OperationalActions $operations): int
    {
        $action = match ($this->argument('target')) {
            'maintenance' => 'disable_maintenance',
            'local-login' => 'enable_local_login',
            default => null,
        };
        if (! $operations->isLocalEnvironment() || $action === null) {
            $this->error('Pemulihan tersedia di lingkungan lokal untuk target maintenance atau local-login.');

            return self::FAILURE;
        }

        try {
            $result = $operations->run($action, (string) Str::uuid(), null, 'cli');
        } catch (Throwable) {
            $this->error('Pemulihan tidak selesai. Periksa database dan status lingkungan sebelum mengulang.');

            return self::FAILURE;
        }

        if ($result['http'] !== 200) {
            $this->error('Pemulihan ditolak atau belum selesai: '.$result['message']);

            return self::FAILURE;
        }

        $this->info('Pemulihan tercatat: '.$result['operation']['execution_reference'].' ('.$result['operation']['result_code'].')');

        return self::SUCCESS;
    }
}