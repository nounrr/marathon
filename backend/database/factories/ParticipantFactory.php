<?php

namespace Database\Factories;

use App\Models\Participant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Participant>
 */
class ParticipantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'birth_date' => fake()->dateTimeBetween('-50 years', '-20 years')->format('Y-m-d'),
            'gender' => fake()->randomElement(['m', 'f']),
            'nationality' => 'MA',
            'city' => 'Tanger',
            'is_self' => true,
        ];
    }

    public function child(int $age = 9): static
    {
        return $this->state(fn () => [
            'birth_date' => now()->subYears($age)->subMonths(2)->format('Y-m-d'),
            'is_self' => false,
        ]);
    }
}
