<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Colonnes de la table `banned_words` (générées depuis le schéma).
 *
 * @property int $id
 * @property string $word
 * @property string|null $locale
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class BannedWord extends Model
{
    protected $guarded = [];
}
