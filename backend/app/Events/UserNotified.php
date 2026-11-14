<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Notification affichée dans l'app (canal privé user.{ulid}).
 */
class UserNotified implements ShouldBroadcast
{
    use Dispatchable;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public string $userUlid,
        public string $title,
        public string $body,
        public array $data = [],
    ) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('user.'.$this->userUlid);
    }

    public function broadcastAs(): string
    {
        return 'UserNotified';
    }
}
