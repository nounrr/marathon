<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Colonnes de la table `post_targets` (générées depuis le schéma).
 *
 * @property int $id
 * @property int $post_id
 * @property string $target_type
 * @property string|null $target_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PostTarget extends Model
{
    protected $guarded = [];
}
