<?php

namespace App\Models;

use App\Enums\CertificateStatus;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Colonnes de la table `medical_certificates` (générées depuis le schéma).
 *
 * @property int $id
 * @property string $ulid
 * @property int $registration_id
 * @property string|null $file_path
 * @property CertificateStatus $status
 * @property Carbon|null $consent_at
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property string|null $reject_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class MedicalCertificate extends Model
{
    use HasPublicUlid;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['status' => CertificateStatus::class, 'reviewed_at' => 'datetime', 'consent_at' => 'datetime'];
    }

    /** @return BelongsTo<Registration, $this> */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
