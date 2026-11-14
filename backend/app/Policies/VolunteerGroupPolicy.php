<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VolunteerGroup;

class VolunteerGroupPolicy
{
    /**
     * Voir le groupe : ses membres, ses responsables et les admins.
     */
    public function view(User $user, VolunteerGroup $group): bool
    {
        return $user->isAdmin() || $group->hasMember($user);
    }

    /**
     * Gérer le groupe (tâches, pointage, présences) : ses responsables et les admins.
     */
    public function manage(User $user, VolunteerGroup $group): bool
    {
        return $user->isAdmin() || $group->hasLead($user);
    }
}
