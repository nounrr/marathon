<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

/**
 * Publication : actualité (news), annonce urgente (alert), pub sponsor (sponsor) ou rappel (reminder).
 */
class Post extends Model
{
    use HasPublicUlid, HasTranslations, SoftDeletes;

    public const TYPES = ['news', 'alert', 'sponsor', 'reminder'];

    public const TARGET_TYPES = ['all', 'race', 'parents', 'volunteers', 'group', 'locale', 'country'];

    protected $guarded = [];

    /** @var list<string> */
    public array $translatable = ['title', 'body'];

    protected function casts(): array
    {
        return [
            'publish_at' => 'datetime',
            'expires_at' => 'datetime',
            'published_at' => 'datetime',
            'send_push' => 'boolean',
        ];
    }

    /** @return HasMany<PostTarget, $this> */
    public function targets(): HasMany
    {
        return $this->hasMany(PostTarget::class);
    }

    /** @return HasMany<PostEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(PostEvent::class);
    }

    public function isLive(): bool
    {
        return $this->status === 'published' && ($this->expires_at === null || $this->expires_at > now());
    }

    /**
     * @return array{delivered: int, viewed: int, clicked: int}
     */
    public function stats(): array
    {
        $counts = $this->events()->selectRaw('event, count(*) as total')->groupBy('event')->pluck('total', 'event');

        return [
            'delivered' => (int) ($counts['delivered'] ?? 0),
            'viewed' => (int) ($counts['viewed'] ?? 0),
            'clicked' => (int) ($counts['clicked'] ?? 0),
        ];
    }
}
