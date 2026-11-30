<?php

namespace App\Console\Commands;

use App\Services\ConversationBroadcasts;
use App\Services\NotificationBroadcastRetry;
use Illuminate\Console\Command;

class RetryNotificationBroadcasts extends Command
{
    protected $signature = 'creative:retry-notification-broadcasts';

    protected $description = 'Coba kirim ulang sinyal notifikasi yang gagal';

    public function handle(NotificationBroadcastRetry $retry, ConversationBroadcasts $conversations): int
    {
        $this->info('Sinyal dicoba ulang: '.($retry->run() + $conversations->run()));

        return self::SUCCESS;
    }
}
