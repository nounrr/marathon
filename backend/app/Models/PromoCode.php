<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Colonnes de la table `promo_codes` (générées depuis le schéma).
 *
 * @property int $id
 * @property string $code
 * @property string $type
 * @property int $value
 * @property int|null $max_uses
 * @property int $used_count
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property array<array-key, mixed>|null $race_ids
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class PromoCode extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'race_ids' => 'array', 'is_active' => 'boolean'];
    }

    public function isUsable(): bool
    {
        return $this->is_active
            && ($this->starts_at === null || $this->starts_at <= now())
            && ($this->ends_at === null || $this->ends_at > now())
            && ($this->max_uses === null || $this->used_count < $this->max_uses);
    }

    public function appliesTo(Race $race): bool
    {
        return empty($this->race_ids) || in_array($race->id, array_map('intval', $this->race_ids), true);
    }

    /**
     * Réduction sur un montant donné (en centimes), jamais supérieure au montant.
     */
    public function discountFor(int $eligibleCents): int
    {
        $discount = $this->type === 'percent'
            ? (int) floor($eligibleCents * min(100, $this->value) / 100)
            : $this->value;

        return min($eligibleCents, $discount);
    }
}
