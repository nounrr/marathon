<?php

namespace App\Policies;

use App\Models\Registration;
use App\Models\User;

class RegistrationPolicy
{
    public function view(User $user, Registration $registration): bool
    {
        return $registration->user_id === $user->id || $user->isAdmin();
    }

    public function update(User $user, Registration $registration): bool
    {
        return $registration->user_id === $user->id;
    }
}
