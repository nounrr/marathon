<?php

use App\Enums\RegistrationStatus;
use App\Models\ChatChannel;
use App\Models\Post;
use App\Models\Race;
use App\Models\Registration;
use App\Models\Task;
use App\Models\User;
use App\Models\VolunteerGroup;
use App\Models\VolunteerProfile;
use Database\Seeders\DemoSeeder;

it('crée les données de démonstration prévues par le cahier des charges', function () {
    $this->seed(DemoSeeder::class);

    expect(Race::count())->toBe(4)
        ->and(User::role('runner')->count())->toBe(50)
        ->and(VolunteerProfile::count())->toBe(30)
        ->and(VolunteerGroup::count())->toBe(4)
        ->and(VolunteerGroup::all()->every(fn ($group) => $group->leads()->count() === 1))->toBeTrue()
        ->and(Task::count())->toBe(12)
        ->and(Post::where('status', 'published')->count())->toBe(5)
        ->and(ChatChannel::count())->toBe(13)
        ->and(Registration::where('status', RegistrationStatus::Paid)->count())->toBeGreaterThan(40);

    $this->getJson('/api/v1/races')->assertOk()->assertJsonCount(4, 'data');
    $this->getJson('/api/v1/feed')->assertOk()->assertJsonCount(3, 'data.items');
});
