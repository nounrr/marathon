<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('attribue un ULID public à chaque compte', function () {
    $user = User::factory()->create();

    expect(Str::isUlid($user->ulid))->toBeTrue()
        ->and($user->getRouteKey())->toBe($user->ulid);
});
