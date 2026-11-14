<?php

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;

beforeEach(fn () => $this->seed(RoleSeeder::class));

it('redirige un visiteur vers la page de connexion', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('refuse le panneau à un coureur', function () {
    $user = User::factory()->create()->assignRole(Role::Runner->value);

    $this->actingAs($user)->get('/admin')->assertForbidden();
});

it('ouvre le panneau aux admins et super admins', function (Role $role) {
    $user = User::factory()->create()->assignRole($role->value);

    $this->actingAs($user)->get('/admin')->assertOk();
})->with([Role::SuperAdmin, Role::Admin]);

it('refuse le panneau à un admin désactivé', function () {
    $user = User::factory()->create(['is_active' => false])->assignRole(Role::Admin->value);

    $this->actingAs($user)->get('/admin')->assertForbidden();
});
