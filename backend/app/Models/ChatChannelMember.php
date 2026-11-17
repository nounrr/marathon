<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Colonnes de la table `chat_channel_members` (générées depuis le schéma).
 *
 * @property int $id
 * @property int $channel_id
 * @property int $user_id
 * @property int|null $last_read_message_id
 * @property Carbon|null $muted_until
 * @property Carbon|null $blocked_until
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ChatChannelMember extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['muted_until' => 'datetime', 'blocked_until' => 'datetime'];
    }
}
