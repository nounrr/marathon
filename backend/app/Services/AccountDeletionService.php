<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Suppression d'un compte depuis l'app : anonymisation des données personnelles.
 * Les commandes et paiements restent en base (obligation comptable).
 */
class AccountDeletionService
{
    public function delete(User $user): void
    {
        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->deviceTokens()->delete();

            foreach ($user->participants as $participant) {
                $participant->forceFill([
                    'first_name' => 'Anonyme',
                    'last_name' => '',
                    'birth_date' => null,
                    'gender' => null,
                    'nationality' => null,
                    'city' => null,
                    'club' => null,
                    'emergency_contact' => null,
                ])->save();
                $participant->delete();
            }

            foreach (config('deuxmers.account_deletion_hooks', []) as $hook) {
                app($hook)($user);
            }

            $user->syncRoles([]);
            $user->forceFill([
                'name' => 'Compte supprimé',
                'email' => 'deleted-'.strtolower($user->ulid).'@anonymized.invalid',
                'phone' => null,
                'avatar' => null,
                'country' => null,
                'password' => Str::random(40),
                'notification_prefs' => null,
                'is_active' => false,
                'email_verified_at' => null,
                'phone_verified_at' => null,
            ])->save();
            $user->delete();
        });
    }
}
