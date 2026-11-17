<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Appartenance d'un bénévole à un groupe : membre ou responsable (lead).
 * Accessible par ->membership sur les relations groups() et members().
 *
 * @property int $id
 * @property int $group_id
 * @property int $volunteer_profile_id
 * @property string $role
 */
class GroupMembership extends Pivot
{
    protected $table = 'volunteer_group_members';

    public $incrementing = true;

    public function isLead(): bool
    {
        return $this->role === 'lead';
    }
}
