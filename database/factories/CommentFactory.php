<?php

namespace Database\Factories;

use App\Enums\CommentStatus;
use App\Models\Album;
use App\Models\Comment;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Comment>
 */
class CommentFactory extends Factory
{
    /** Faker fa_IR realText حافظه‌ی زیادی می‌گیرد؛ متن‌های سبک جایگزین شد. */
    private const LINES = [
            'در این آهنگ حال و هوای شب‌های بارانی جریان دارد',
            'صدایی آرام که تا دیروقت همراه آدم می‌ماند',
            'ملودی ساده‌ای که بارها شنیده می‌شود',
            'خاطره‌ی روزهای دور در هر نت زنده می‌شود',
            'لحظه‌های خوب همیشه زود می‌گذرند',
            'با هر شنیدن حس تازه‌ای به آدم می‌دهد',
            'کلمات ساده و احساسی که به دل می‌نشینند',
            'ریتمی آرام برای آخر یک روز شلوغ',
        ];

    public function definition(): array
    {
        return [
            'song_id' => Song::factory(),
            'user_id' => User::factory(),
            'body' => fake()->randomElement(self::LINES),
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

    /** کامنت زیر یک آلبوم (بدون آهنگ). */
    public function onAlbum(?Album $album = null): static
    {
        return $this->state(fn () => ['song_id' => null, 'album_id' => $album?->getKey() ?? Album::factory()]);
    }

    /** کامنت زیر یک پلی‌لیست عمومی (بدون آهنگ). */
    public function onPlaylist(?Playlist $playlist = null): static
    {
        return $this->state(fn () => [
            'song_id' => null,
            'album_id' => null,
            'playlist_id' => $playlist?->getKey() ?? Playlist::factory()->public(),
        ]);
    }

    public function replyTo(Comment $parent): static
    {
        return $this->state(fn () => [
            'song_id' => $parent->song_id,
            'album_id' => $parent->album_id,
            'playlist_id' => $parent->playlist_id,
            'parent_id' => $parent->getKey(),
        ]);
    }
}
