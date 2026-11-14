<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Une tâche du groupe a été créée, modifiée ou cochée (canal privé group.{ulid}).
 */
class TaskUpdated implements ShouldBroadcast
{
    use Dispatchable;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(public string $groupUlid, public array $payload) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('group.'.$this->groupUlid);
    }

    public function broadcastAs(): string
    {
        return 'TaskUpdated';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
