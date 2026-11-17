<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Transfert d'un dossard vers un autre participant.
 *
 * @property int $id
 * @property string $ulid
 * @property int $registration_id
 * @property int $from_participant_id
 * @property int $from_user_id
 * @property string $to_email
 * @property int|null $to_user_id
 * @property int|null $order_id
 * @property string $status
 * @property int $fee_cents
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Transfer extends Model
{
    use HasPublicUlid;

    protected $guarded = [];

    /** @return BelongsTo<Registration, $this> */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function fromUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id')->withTrashed();
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
