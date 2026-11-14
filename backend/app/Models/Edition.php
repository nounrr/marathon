<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Database\Factories\EditionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

/**
 * Une édition = une année de l'événement.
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
