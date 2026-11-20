<?php

namespace Database\Factories;

use App\Models\Artist;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Artist>
 */
class ArtistFactory extends Factory
{
    public function definition(): array
    {
        $persian = fake('fa_IR');

        return [
            'name' => $persian->name(),
            'birth_date' => fake()->dateTimeBetween('-70 years', '-20 years')->format('Y-m-d'),
            'death_date' => null,
            'bio' => $persian->realText(300),
        ];
    }

    public function deceased(): static
    {
        return $this->state(function () {
            $birth = fake()->dateTimeBetween('-90 years', '-50 years');
            $death = fake()->dateTimeBetween((clone $birth)->modify('+30 years'), '-1 year');

            return [
                'birth_date' => $birth->format('Y-m-d'),
                'death_date' => $death->format('Y-m-d'),
            ];
        });
    }
}
