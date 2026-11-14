<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        // Le super admin est créé seulement si ses identifiants sont dans .env.
        $admin = config('deuxmers.super_admin');

        if ($admin['email'] && $admin['password']) {
            $user = User::firstOrCreate(
                ['email' => $admin['email']],
                ['name' => $admin['name'], 'password' => $admin['password'], 'locale' => 'fr'],
            );
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole(Role::SuperAdmin->value);
        }
    }
}
