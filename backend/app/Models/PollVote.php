<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Colonnes de la table `poll_votes` (générées depuis le schéma).
 *
 * @property int $id
 * @property int $message_id
 * @property int $user_id
 * @property int $option_index
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PollVote extends Model
{
    protected $guarded = [];
}
