<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Colonnes de la table `waitlist_entries` (générées depuis le schéma).
 *
 * @property int $id
 * @property string $ulid
 * @property int $race_id
 * @property int $participant_id
 * @property int $user_id
 * @property int $position
 * @property Carbon|null $notified_at
 * @property Carbon|null $expires_at
 * @property string $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class WaitlistEntry extends Model
{
    use HasPublicUlid;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['notified_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    /** @return BelongsTo<Race, $this> */
    public function race(): BelongsTo
    {
        return $this->belongsTo(Race::class);
    }

    /** @return BelongsTo<Participant, $this> */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
