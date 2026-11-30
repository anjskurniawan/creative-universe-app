<?php

namespace App\Services;

use App\Events\ConversationUpdated;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ConversationBroadcasts
{
    private const MAX_ATTEMPTS = 4;

    public function record(int $message, int $conversation): void
    {
        DB::table('conversation_broadcasts')->insert([
            'message_id' => $message, 'conversation_id' => $conversation, 'next_attempt_at' => now(),
        ]);
    }

    public function deliver(int $message): bool
    {
        $pending = DB::table('conversation_broadcasts')->where('message_id', $message)->where('status', 'pending');
        $entry = (clone $pending)->where('next_attempt_at', '<=', now())->first();
        if (! $entry) {
            return false;
        }

        $lease = now()->addMinutes(5)->format('Y-m-d H:i:s');
        $leased = (clone $pending)->where('next_attempt_at', $lease)->where('attempts', $entry->attempts);
        if (! (clone $pending)->where('next_attempt_at', $entry->next_attempt_at)
            ->where('attempts', $entry->attempts)->update(['next_attempt_at' => $lease])) {
            return false;
        }

        try {
            event(new ConversationUpdated((int) $entry->conversation_id));
        } catch (Throwable $failure) {
            $attempts = (int) $entry->attempts + 1;
            $leased->update([
                'attempts' => $attempts,
                'status' => $attempts >= self::MAX_ATTEMPTS ? 'exhausted' : 'pending',
                'next_attempt_at' => now()->addMinutes(2 ** ($attempts - 1)),
                'last_failed_at' => now(),
            ]);
            Log::warning('Conversation broadcast failed', [
                'message_id' => $message, 'attempts' => $attempts, 'error' => get_class($failure),
            ]);

            return true;
        }

        $leased->delete();

        return true;
    }

    public function run(): int
    {
        $messages = DB::table('conversation_broadcasts')->where('status', 'pending')
            ->where('next_attempt_at', '<=', now())->orderBy('next_attempt_at')->orderBy('message_id')->limit(100)
            ->pluck('message_id');
        $processed = 0;
        foreach ($messages as $message) {
            $processed += (int) $this->deliver((int) $message);
        }

        return $processed;
    }
}
