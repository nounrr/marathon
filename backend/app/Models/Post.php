<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Translatable\HasTranslations;

/**
 * Publication : actualité (news), annonce urgente (alert), pub sponsor (sponsor) ou rappel (reminder).
 *
 * @property int $id
 * @property string $ulid
 * @property string $type
 * @property string $title
 * @property string|null $body
 * @property string|null $image_path
 * @property string|null $video_url
 * @property string|null $link
 * @property string|null $promo_code
 * @property string|null $sponsor_name
 * @property string $placement
 * @property string|null $banner_screen
 * @property Carbon|null $publish_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $published_at
 * @property bool $send_push
 * @property string $status
 * @property int $recipients_count
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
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
