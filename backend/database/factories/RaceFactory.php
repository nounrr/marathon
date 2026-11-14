<?php

namespace Database\Factories;

use App\Models\Edition;
use App\Models\Race;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Race>
 */
class RaceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'edition_id' => Edition::factory(),
            'name' => ['fr' => 'Semi-marathon', 'en' => 'Half marathon', 'ar' => 'نصف الماراثون'],
            'slug' => 'semi-'.fake()->unique()->numberBetween(1, 99999),
            'distance_m' => 21097,
            'starts_at' => now()->addMonths(4)->setTime(8, 0),
            'min_age' => 18,
            'max_age' => null,
            'capacity' => 100,
            'bib_from' => 1,
            'bib_to' => 4999,
            'registration_opens_at' => now()->subMonth(),
            'registration_closes_at' => now()->addMonths(3),
            'is_kids' => false,
            'requires_certificate' => true,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Race $race) {
            if ($race->prices()->doesntExist()) {
                $race->prices()->create([
                    'label' => 'Normal',
                    'amount_cents' => $race->is_kids ? 5000 : 25000,
                    'starts_at' => now()->subMonth(),
                    'ends_at' => now()->addMonths(3),
                ]);
            }
        });
    }

    public function kids(): static
    {
        return $this->state(fn () => [
            'name' => ['fr' => '800 m enfants', 'en' => 'Kids 800 m'],
            'slug' => 'kids-'.fake()->unique()->numberBetween(1, 99999),
            'distance_m' => 800,
            'min_age' => 6,
            'max_age' => 11,
            'bib_from' => 9000,
            'bib_to' => 9499,
            'is_kids' => true,
        ]);
    }
}
