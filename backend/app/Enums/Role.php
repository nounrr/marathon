<?php

namespace App\Enums;

/**
 * Rôles globaux (spatie/laravel-permission).
 *
 * Le rôle de responsable de groupe n'est pas global : il est porté par la
 * colonne `role` de `volunteer_group_members` (étape 5).
 */
enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Volunteer = 'volunteer';
    case Runner = 'runner';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Rôles autorisés à ouvrir le panneau /admin.
     *
     * @return list<string>
     */
    public static function panelRoles(): array
    {
        return [self::SuperAdmin->value, self::Admin->value];
    }
}
