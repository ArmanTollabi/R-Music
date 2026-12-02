<?php

namespace Database\Factories;

use App\Enums\PlaylistVisibility;
use App\Models\Playlist;
use App\Models\User;
use App\Support\Persian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Playlist>
 */
class PlaylistFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => 'پلی‌لیست '.Persian::digits(fake()->unique()->numberBetween(1, 99999)),
            'description' => null,
            'visibility' => PlaylistVisibility::Private,
        ];
    }

    public function public(): static
    {
        return $this->state(['visibility' => PlaylistVisibility::Public]);
    }

    public function private(): static
    {
        return $this->state(['visibility' => PlaylistVisibility::Private]);
    }
}
