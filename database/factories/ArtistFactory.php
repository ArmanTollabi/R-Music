<?php

namespace Database\Factories;

use App\Models\Artist;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Artist>
 */
class ArtistFactory extends Factory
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
        $persian = fake('fa_IR');

        return [
            'name' => $persian->name(),
            'birth_date' => fake()->dateTimeBetween('-70 years', '-20 years')->format('Y-m-d'),
            'death_date' => null,
            'bio' => implode(' ', fake()->randomElements(self::LINES, 3)),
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
