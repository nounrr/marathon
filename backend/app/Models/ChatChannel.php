<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/**
 * Salon de chat. Son type décide qui peut le lire :
 * public, race, parents, volunteers, group, announcement.
 */
class ChatChannel extends Model
{
    use HasPublicUlid, HasTranslations;

    public const TYPES = ['public', 'race', 'parents', 'volunteers', 'group', 'announcement'];

    protected $guarded = [];

    /** @var list<string> */
    public array $translatable = ['name'];

    protected function casts(): array
    {
        return ['is_archived' => 'boolean', 'archived_at' => 'datetime'];
    }

    /** @return BelongsTo<Race, $this> */
    public function race(): BelongsTo
    {
        return $this->belongsTo(Race::class);
    }

    /** @return BelongsTo<VolunteerGroup, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(VolunteerGroup::class, 'group_id')->withTrashed();
    }

    /** @return HasMany<Message, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'channel_id');
    }

    /** @return HasMany<ChatChannelMember, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(ChatChannelMember::class, 'channel_id');
    }

    public function membershipFor(User $user): ChatChannelMember
    {
        return $this->memberships()->firstOrCreate(['user_id' => $user->id]);
    }
}
