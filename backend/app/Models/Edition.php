<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Database\Factories\EditionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Translatable\HasTranslations;

/**
 * Une édition = une année de l'événement.
 *
 * @property int $id
 * @property string $ulid
 * @property string $name
 * @property int $year
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property string|null $venue
 * @property string|null $image_path
 * @property string $timezone
 * @property bool $is_current
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class Edition extends Model
{
    /** @use HasFactory<EditionFactory> */
    use HasFactory, HasPublicUlid, HasTranslations, SoftDeletes;

    protected $guarded = [];

    /** @var list<string> */
    public array $translatable = ['name'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'is_current' => 'boolean'];
    }

    public static function current(): ?self
    {
        return self::where('is_current', true)->latest('year')->first();
    }

    /** @return HasMany<Race, $this> */
    public function races(): HasMany
    {
        return $this->hasMany(Race::class);
    }
}
