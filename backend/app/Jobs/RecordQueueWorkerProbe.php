<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Cache;

class RecordQueueWorkerProbe implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, Queueable;

    public int $uniqueFor = 900;

    public function __construct(private string $connectionName, private string $queueName)
    {
        $this->onConnection($connectionName);
        $this->onQueue($queueName);
    }

    public function uniqueId(): string
    {
        return hash('sha256', $this->connectionName."\0".$this->queueName);
    }

    public static function key(string $connection, string $queue): string
    {
        return 'operations:queue-worker:'.hash('sha256', $connection."\0".$queue);
    }

    public function handle(): void
    {
        Cache::put(self::key($this->connectionName, $this->queueName), now()->timestamp, now()->addDay());
    }
}
