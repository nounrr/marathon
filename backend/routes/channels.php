<?php

use App\Models\User;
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
