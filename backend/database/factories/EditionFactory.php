<?php

namespace Database\Factories;

use App\Models\Edition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Edition>
 */
class EditionFactory extends Factory
{
    public function definition(): array
    {
        $day = now()->addMonths(4)->startOfDay();

        return [
            'name' => ['fr' => 'Course des Deux Mers '.$day->year, 'en' => 'Two Seas Race '.$day->year],
            'year' => $day->year,
            'starts_on' => $day->copy()->subDay(),
            'ends_on' => $day,
            'venue' => 'Tanger',
            'timezone' => 'Africa/Casablanca',
            'is_current' => true,
        ];
    }
}
