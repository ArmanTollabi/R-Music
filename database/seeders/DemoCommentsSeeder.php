<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Song;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * کامنت‌های نمونه برای آزمایش پنل (تا وقتی صفحه‌ی عمومی کامنت‌گذاری ساخته نشده).
 * اجرا: php artisan db:seed --class=DemoCommentsSeeder
 */
class DemoCommentsSeeder extends Seeder
{
    public function run(): void
    {
        $songs = Song::query()->published()->limit(5)->get();

        if ($songs->isEmpty()) {
            $this->command?->warn('آهنگ منتشرشده‌ای وجود ندارد؛ اول DemoContentSeeder را اجرا کنید.');

            return;
        }

        $users = User::factory()->count(4)->create();

        foreach ($songs as $song) {
            $parents = Comment::factory()
                ->count(2)
                ->recycle([$song])
                ->state(fn () => ['user_id' => $users->random()->id])
                ->create();

            $parents->first()->update(['status' => 'approved', 'approved_at' => now()]);

            Comment::factory()
                ->replyTo($parents->first())
                ->state(fn () => ['user_id' => $users->random()->id])
                ->create();
        }
    }
}
