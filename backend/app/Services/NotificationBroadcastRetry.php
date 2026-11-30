<?php

namespace App\Services;

use App\Events\NotificationUpdated;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class NotificationBroadcastRetry
{
    private const MAX_ATTEMPTS = 4;

    public function record(int $user, int $notification): void
    {
        DB::table('notification_broadcast_failures')->insert([
            'user_id' => $user, 'notification_id' => $notification, 'attempts' => 0,
            'last_failed_at' => now(), 'next_attempt_at' => now(),
        ]);
    }

    public function signal(int $user): void
    {
        $entries = DB::table('notification_broadcast_failures')->where('user_id', $user)
            ->where('attempts', 0)->where('status', 'pending')->where('next_attempt_at', '<=', now())
            ->orderBy('id')->limit(100)->get();
        foreach ($entries as $entry) {
            $this->retry($entry);
        }
    }

    public function run(): int
    {
        $entries = DB::table('notification_broadcast_failures')->where('status', 'pending')
            ->where('next_attempt_at', '<=', now())->orderBy('next_attempt_at')->orderBy('id')->limit(100)->get();
        $retried = 0;
        foreach ($entries as $entry) {
            $retried += (int) $this->retry($entry);
        }

        return $retried;
    }

    private function retry(object $entry): bool
    {
        $current = DB::table('notification_broadcast_failures')->where('id', $entry->id)
            ->where('status', 'pending')->where('next_attempt_at', $entry->next_attempt_at)
            ->where('attempts', $entry->attempts)->where('next_attempt_at', '<=', now());
        // Lease the row while dispatching and permit recovery if the process stops.
        $lease = now()->addMinutes(5)->format('Y-m-d H:i:s');
        if (! $current->update(['next_attempt_at' => $lease])) {
            return false;
        }
        $leased = DB::table('notification_broadcast_failures')->where('id', $entry->id)
            ->where('status', 'pending')->where('next_attempt_at', $lease);
        $attempts = (int) $entry->attempts + 1;

        if (! DB::table('users')->where('id', $entry->user_id)->where('access_status', 'active')->exists()) {
            $leased->update(['status' => 'cancelled']);
            return false;
        }

        try {
            event(new NotificationUpdated((int) $entry->user_id));
        } catch (Throwable $failure) {
            $leased->update([
                'attempts' => $attempts,
                'status' => $attempts >= self::MAX_ATTEMPTS ? 'exhausted' : 'pending',
                'next_attempt_at' => now()->addMinutes(2 ** ($attempts - 1)),
                'last_failed_at' => now(),
            ]);
            Log::warning('Notification broadcast retry failed', [
                'user_id' => $entry->user_id, 'attempts' => $attempts, 'error' => get_class($failure),
            ]);

            return true;
        }

        if ((int) $entry->attempts === 0) {
            $leased->delete();
        } else {
            $leased->update(['status' => 'recovered', 'attempts' => $attempts]);
        }

        return true;
    }
}
