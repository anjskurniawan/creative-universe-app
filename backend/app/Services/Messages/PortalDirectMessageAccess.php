<?php

namespace App\Services\Messages;

use Illuminate\Support\Facades\DB;

final class PortalDirectMessageAccess
{
    public function actor(array $current): int
    {
        abort_unless($current['state'] === 'completed', 403);

        return $current['user']->id;
    }

    public function writable(?string $role, ?string $other): bool
    {
        return $role !== null && $other !== null
            && ! ($role === 'member' && $other === 'member') && ! ($role === 'admin' && $other === 'admin');
    }

    public function member(int $user, int $conversation): ?object
    {
        return DB::table('conversation_members')->join('conversations', 'conversations.id', '=', 'conversation_members.conversation_id')
            ->where('conversation_members.user_id', $user)->where('conversations.id', $conversation)->where('conversations.type', 'direct')
            ->first(['muted_at', 'archived_at', 'last_read_message_id']);
    }
}
