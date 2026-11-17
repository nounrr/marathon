<?php

namespace App\Models;

use App\Enums\CertificateStatus;
use App\Enums\RegistrationStatus;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Colonnes de la table `registrations` (générées depuis le schéma).
 *
 * @property int $id
 * @property string $ulid
 * @property int $order_id
 * @property int $user_id
 * @property int $race_id
 * @property int $participant_id
 * @property int|null $transfer_id
 * @property RegistrationStatus $status
 * @property int $price_cents
 * @property int|null $bib_number
 * @property string|null $start_wave
 * @property string|null $target_time
 * @property string|null $tshirt_size
 * @property array<array-key, mixed>|null $options
 * @property Carbon|null $parental_consent_at
 * @property string|null $parental_consent_name
 * @property Carbon|null $kit_collected_at
 * @property int|null $kit_collected_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class Registration extends Model
{
    use HasPublicUlid, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => RegistrationStatus::class,
            'options' => 'array',
            'parental_consent_at' => 'datetime',
            'kit_collected_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** @return BelongsTo<Race, $this> */
    public function race(): BelongsTo
    {
        return $this->belongsTo(Race::class)->withTrashed();
    }

    /** @return BelongsTo<Participant, $this> */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class)->withTrashed();
    }

    /** @return HasOne<MedicalCertificate, $this> */
    public function certificate(): HasOne
    {
        return $this->hasOne(MedicalCertificate::class);
    }

    /** @return BelongsTo<Transfer, $this> */
    public function transfer(): BelongsTo
    {
        return $this->belongsTo(Transfer::class);
    }

    public function isActive(): bool
    {
        return in_array($this->status, [RegistrationStatus::Paid, RegistrationStatus::Confirmed], true);
    }

    public function certificateApproved(): bool
    {
        return ! $this->race->requires_certificate
            || $this->certificate?->status === CertificateStatus::Approved;
    }

    public function canBeTransferred(): bool
    {
        return $this->isActive()
            && $this->kit_collected_at === null
            && ($this->race->transfer_deadline_at === null || $this->race->transfer_deadline_at > now());
    }
}
