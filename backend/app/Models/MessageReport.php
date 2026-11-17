<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Colonnes de la table `message_reports` (générées depuis le schéma).
 *
 * @property int $id
 * @property int $message_id
 * @property int $reported_by
 * @property string|null $reason
 * @property string $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class MessageReport extends Model
{
    protected $guarded = [];

    /** @return BelongsTo<Message, $this> */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by')->withTrashed();
    }
}
