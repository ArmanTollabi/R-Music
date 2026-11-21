<?php

namespace Database\Factories;

use App\Enums\CommentStatus;
use App\Models\Comment;
use App\Models\Song;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Comment>
 */
class CommentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'song_id' => Song::factory(),
            'user_id' => User::factory(),
            'body' => fake('fa_IR')->realText(120),
            'status' => CommentStatus::Pending,
        ];
    }

    public function approved(?User $by = null): static
    {
        return $this->state(fn () => [
            'status' => CommentStatus::Approved,
            'approved_by' => $by?->getKey(),
            'approved_at' => now(),
        ]);
    }

    public function replyTo(Comment $parent): static
    {
        return $this->state(fn () => ['song_id' => $parent->song_id, 'parent_id' => $parent->getKey()]);
    }
}
