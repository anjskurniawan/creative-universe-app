<?php
namespace App\Events;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
class NotificationUpdated implements ShouldBroadcastNow {
    public function __construct(public int $userId) {}
    public function broadcastOn(): array { return [new PrivateChannel('notifications.'.$this->userId)]; }
    public function broadcastAs(): string { return 'notifications.updated'; }
    public function broadcastWith(): array { return []; }
}
