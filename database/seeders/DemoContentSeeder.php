<?php

namespace Database\Seeders;

use App\Enums\AudioQuality;
use App\Enums\Role;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Song;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * فقط برای محیط توسعه و روی دیتابیس خالی اجرا شود.
 * فایل‌های صوتی ساختگی هستند و دانلودشان کار نمی‌کند.
 * رمز کاربران نمونه رندوم ساخته و فقط در کنسول چاپ می‌شود، جایی ذخیره نمی‌شود.
 */
class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $creator = $this->seedUsers();

        $categories = $this->seedCategories();
        $artists = $this->seedArtists();

        for ($i = 1; $i <= 24; $i++) {
            $song = Song::factory()->create([
                'created_by' => $creator->getKey(),
                'published_at' => now()->subDays(25 - $i)->subMinutes(fake()->numberBetween(0, 600)),
            ]);

            $song->categories()->attach(
                $categories->random(fake()->numberBetween(1, 2))->pluck('id')->all()
            );

            // هر چهارمین آهنگ بی‌کلام است.
            if ($i % 4 !== 0) {
                $picked = $artists->random(fake()->numberBetween(1, 2))->values();
                foreach ($picked as $position => $artist) {
                    $song->artists()->attach($artist->getKey(), ['position' => $position]);
                }
            }

            $this->attachFiles($song, bothQualities: $i % 2 === 0);
        }

        Song::factory()->draft()->create(['created_by' => $creator->getKey()])
            ->categories()->attach($categories->first()->getKey());
    }

    private function seedUsers(): User
    {
        $creator = null;

        foreach ([
                     'creator' => [Role::Creator, 'سازنده نمونه'],
                     'author' => [Role::Author, 'نویسنده نمونه'],
                     'user' => [Role::User, 'کاربر نمونه'],
                 ] as $key => [$role, $name]) {
            $password = Str::password(12, symbols: false);

            $user = User::unguarded(fn () => User::query()->firstOrCreate(
                ['email' => $key.'@example.test'],
                ['name' => $name, 'password' => Hash::make($password), 'role' => $role->value],
            ));

            if ($user->wasRecentlyCreated) {
                $this->command?->info("{$user->email}  /  {$password}");
            }

            if ($role === Role::Creator) {
                $creator = $user;
            }
        }

        return $creator;
    }

    private function seedCategories(): \Illuminate\Support\Collection
    {
        $pop = Category::factory()->create(['name' => 'پاپ']);
        $popIranian = Category::factory()->create(['name' => 'پاپ ایرانی', 'parent_id' => $pop->getKey()]);
        $traditional = Category::factory()->create(['name' => 'سنتی']);
        $rock = Category::factory()->create(['name' => 'راک']);
        $instrumental = Category::factory()->create(['name' => 'بی‌کلام']);

        return collect([$pop, $popIranian, $traditional, $rock, $instrumental]);
    }

    private function seedArtists(): \Illuminate\Support\Collection
    {
        return Artist::factory()->count(6)->create()
            ->push(Artist::factory()->deceased()->create());
    }

    private function attachFiles(Song $song, bool $bothQualities): void
    {
        $qualities = $bothQualities
            ? [AudioQuality::Kbps128, AudioQuality::Kbps320]
            : [AudioQuality::Kbps128];

        foreach ($qualities as $quality) {
            $song->files()->create([
                'quality' => $quality,
                'path' => 'demo/placeholder-'.$quality->value.'.mp3',
                'size_bytes' => $quality->value * 30_000,
            ]);
        }
    }
}
