<?php

use App\Models\User;
use App\Models\VolunteerGroup;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Canaux privés Reverb
|--------------------------------------------------------------------------
| user.{ulid}  : notifications dans l'app (étape 1)
| chat.{id}    : étape 7 — group.{id} : étapes 5 et 6
*/

Broadcast::channel('user.{ulid}', function (User $user, string $ulid): bool {
    return $user->ulid === $ulid;
});

// Avancement des tâches, pointages et alertes d'un groupe : ses membres et les admins.
Broadcast::channel('group.{ulid}', function (User $user, string $ulid): bool {
    $group = VolunteerGroup::where('ulid', $ulid)->first();

    return $group !== null && $user->can('view', $group);
});
