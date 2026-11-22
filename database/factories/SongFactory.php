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
    /** متن‌های نمونه؛ Faker fa_IR realText حافظه‌ی زیادی می‌گیرد و تست‌ها را از حافظه می‌اندازد. */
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
            'title' => 'آهنگ '.Persian::digits(fake()->unique()->numberBetween(1, 99999)),
            'lyrics' => implode("\n", fake()->randomElements(self::LINES, 6)),
            'published_at' => now()->subDays(fake()->numberBetween(0, 60)),
        ];
    }

    public function draft(): static
    {
        return $this->state(['published_at' => null]);
    }
}
