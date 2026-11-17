<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Colonnes de la table `post_events` (générées depuis le schéma).
 *
 * @property int $id
 * @property int $post_id
 * @property int|null $user_id
 * @property string $event
 * @property Carbon|null $created_at
 */
class PostEvent extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];
}
