<?php

namespace App\Http\Resources;

use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

/**
 * @mixin Message
 */
class MessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $deleted = $this->isDeleted();

        return [
            'id' => $this->ulid,
            'channel_id' => $this->channel->ulid,
            'user' => ['id' => $this->user->ulid, 'name' => $this->user->name, 'avatar' => $this->user->avatar],
            'type' => $this->type,
            'body' => $deleted ? null : $this->body,
            'deleted' => $deleted,
            // Pièce jointe privée : URL signée valable 10 minutes.
            'attachment_url' => ! $deleted && $this->attachment_path ? URL::temporarySignedRoute(
                'files.chat',
                now()->addMinutes(config('deuxmers.signed_url_minutes')),
                ['message' => $this->ulid],
            ) : null,
            'duration' => $this->meta['duration'] ?? null,
            'poll' => $this->type === 'poll' && ! $deleted ? $this->poll($request) : null,
            'reply_to' => $this->replyTo ? [
                'id' => $this->replyTo->ulid,
                'user_name' => $this->replyTo->user->name,
                'body' => $this->replyTo->isDeleted() ? null : str($this->replyTo->body ?? '')->limit(80)->toString(),
            ] : null,
            'is_pinned' => $this->is_pinned,
            'is_urgent' => $this->is_urgent,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }

    /**
     * @return array{options: list<array{text: string, votes: int}>, total: int, my_vote: int|null}
     */
    private function poll(Request $request): array
    {
        $votes = $this->votes()->get(['user_id', 'option_index']);
        $userId = $request->user()?->id;

        return [
            'options' => collect($this->pollOptions())->map(fn (string $text, int $index) => [
                'text' => $text,
                'votes' => $votes->where('option_index', $index)->count(),
            ])->values()->all(),
            'total' => $votes->count(),
            'my_vote' => $userId ? $votes->firstWhere('user_id', $userId)?->option_index : null,
        ];
    }
}
