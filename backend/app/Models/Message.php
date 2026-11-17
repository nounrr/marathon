<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Colonnes de la table `messages` (générées depuis le schéma).
 *
 * @property int $id
 * @property string $ulid
 * @property int $channel_id
 * @property int $user_id
 * @property string|null $body
 * @property string $type
 * @property string|null $attachment_path
 * @property array<array-key, mixed>|null $meta
 * @property int|null $reply_to_id
 * @property bool $is_pinned
 * @property bool $is_urgent
 * @property int|null $deleted_by
 * @property Carbon|null $deleted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Message extends Model
{
    use HasPublicUlid;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['meta' => 'array', 'is_pinned' => 'boolean', 'is_urgent' => 'boolean', 'deleted_at' => 'datetime'];
    }

    /** @return BelongsTo<ChatChannel, $this> */
    public function channel(): BelongsTo
    {
        return $this->belongsTo(ChatChannel::class, 'channel_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** @return BelongsTo<Message, $this> */
    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_id');
    }

    /** @return HasMany<PollVote, $this> */
    public function votes(): HasMany
    {
        return $this->hasMany(PollVote::class);
    }

    /** @return HasMany<MessageReport, $this> */
    public function reports(): HasMany
    {
        return $this->hasMany(MessageReport::class);
    }

    /**
     * Réponses d'un sondage.
     *
     * @return list<string>
     */
    public function pollOptions(): array
    {
        return array_values(array_filter($this->meta['options'] ?? [], 'is_string'));
    }

    public function isDeleted(): bool
    {
        return $this->deleted_at !== null;
    }
}
