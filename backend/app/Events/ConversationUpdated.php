<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class ConversationUpdated implements ShouldBroadcastNow
{
    public function __construct(public int $conversationId) {}
    public function broadcastOn(): array { return [new PrivateChannel('conversation.'.$this->conversationId)]; }
    public function broadcastAs(): string { return 'conversation.updated'; }
    public function broadcastWith(): array { return []; }
}
