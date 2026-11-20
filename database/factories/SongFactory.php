<?php

namespace Database\Factories;

use App\Models\Song;
use App\Support\Persian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Song>
 */
class SongFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => 'آهنگ '.Persian::digits(fake()->unique()->numberBetween(1, 99999)),
            'lyrics' => fake('fa_IR')->realText(600),
            'published_at' => now()->subDays(fake()->numberBetween(0, 60)),
        ];
    }

    public function draft(): static
    {
        return $this->state(['published_at' => null]);
    }
}
