<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function isDeleted(): bool
    {
        return $this->deleted_at !== null;
    }
}
