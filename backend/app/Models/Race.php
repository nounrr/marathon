<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use App\Models\Concerns\HasPublicUlid;
use Database\Factories\RaceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Translatable\HasTranslations;

/**
 * Une course = une épreuve d'une édition (semi, 10 km, 800 m, 1500 m).
 *
 * @property int $id
 * @property string $ulid
 * @property int $edition_id
 * @property string $name
 * @property string $slug
 * @property int $distance_m
 * @property Carbon $starts_at
 * @property int $min_age
 * @property int|null $max_age
 * @property int $capacity
 * @property int $bib_from
 * @property int $bib_to
 * @property Carbon $registration_opens_at
 * @property Carbon $registration_closes_at
 * @property bool $is_kids
 * @property string|null $image_path
 * @property bool $requires_certificate
 * @property array<array-key, mixed>|null $options
 * @property int $transfer_fee_cents
 * @property Carbon|null $transfer_deadline_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class Race extends Model
{
    /** @use HasFactory<RaceFactory> */
    use HasFactory, HasPublicUlid, HasTranslations, SoftDeletes;

    protected $guarded = [];

    /** @var list<string> */
    public array $translatable = ['name'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'registration_opens_at' => 'datetime',
            'registration_closes_at' => 'datetime',
            'transfer_deadline_at' => 'datetime',
            'is_kids' => 'boolean',
            'requires_certificate' => 'boolean',
            'options' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Chaque course a automatiquement son salon de chat.
        static::created(function (self $race) {
            ChatChannel::create(['type' => 'race', 'name' => $race->getTranslations('name'), 'race_id' => $race->id]);
        });
    }

    /** @return BelongsTo<Edition, $this> */
    public function edition(): BelongsTo
    {
        return $this->belongsTo(Edition::class);
    }

    /** @return HasMany<RacePrice, $this> */
    public function prices(): HasMany
    {
        return $this->hasMany(RacePrice::class);
    }

    /** @return HasMany<Registration, $this> */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /** @return HasMany<WaitlistEntry, $this> */
    public function waitlistEntries(): HasMany
    {
        return $this->hasMany(WaitlistEntry::class);
    }

    /**
     * Tarif de la période en cours (early bird, normal, tardif).
     */
    public function currentPrice(): ?RacePrice
    {
        $prices = $this->relationLoaded('prices') ? $this->prices : $this->prices()->get();

        return $prices->first(fn (RacePrice $price) => $price->starts_at <= now() && $price->ends_at > now());
    }

    public function isRegistrationOpen(): bool
    {
        return $this->registration_opens_at <= now() && $this->registration_closes_at > now();
    }

    /**
     * Places prises : inscriptions payées ou confirmées, paniers en cours de
     * paiement (réservation de 20 minutes) et places proposées à la liste d'attente.
     */
    public function occupiedCount(?int $ignoreWaitlistParticipantId = null): int
    {
        $registered = $this->registrations()
            ->where(function ($query) {
                $query->whereIn('status', [RegistrationStatus::Paid, RegistrationStatus::Confirmed])
                    ->orWhere(function ($pending) {
                        $pending->where('status', RegistrationStatus::PendingPayment)
                            ->whereNull('transfer_id')
                            ->whereHas('order', fn ($order) => $order->where('expires_at', '>', now()));
                    });
            })
            ->count();

        $offered = $this->waitlistEntries()
            ->where('status', 'notified')
            ->where('expires_at', '>', now())
            ->when($ignoreWaitlistParticipantId, fn ($query, $id) => $query->where('participant_id', '!=', $id))
            ->count();

        return $registered + $offered;
    }

    public function remainingPlaces(): int
    {
        return max(0, $this->capacity - $this->occupiedCount());
    }

    /**
     * @return array{key: string, name: array<string, string>, price_cents: int}|null
     */
    public function option(string $key): ?array
    {
        return collect($this->options ?? [])->firstWhere('key', $key);
    }
}
