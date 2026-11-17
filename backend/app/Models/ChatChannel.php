<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Translatable\HasTranslations;

/**
 * Salon de chat. Son type décide qui peut le lire :
 * public, race, parents, volunteers, group, announcement.
 *
 * @property int $id
 * @property string $ulid
 * @property string $type
 * @property string $name
 * @property int|null $race_id
 * @property int|null $group_id
 * @property bool $is_archived
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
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
