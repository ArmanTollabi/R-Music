<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Song;
use App\Services\ImageVariants;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImagesVariantsCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! ImageVariants::supported()) {
            $this->markTestSkipped('GD با پشتیبانی WebP لازم است.');
        }

        Storage::fake('public');
    }

    public function test_backfill_builds_missing_variants_and_skips_existing_ones(): void
    {
        $variants = app(ImageVariants::class);
        $song = Song::factory()->create(['cover_path' => UploadedFile::fake()->image('a.jpg', 800, 800)->store('songs/covers', 'public')]);
        $artist = Artist::factory()->create(['photo_path' => UploadedFile::fake()->image('b.jpg', 600, 600)->store('artists', 'public')]);
        Song::factory()->create(['cover_path' => 'songs/covers/gone.jpg']);

        $this->artisan('images:variants')
            ->expectsOutputToContain('ساخته‌شده: 2 | از قبل بود: 0 | فایل گم‌شده: 1 | ناموفق: 0')
            ->assertSuccessful();

        $this->assertTrue($variants->has($song->cover_path));
        $this->assertTrue($variants->has($artist->photo_path));

        $this->artisan('images:variants')
            ->expectsOutputToContain('ساخته‌شده: 0 | از قبل بود: 2 | فایل گم‌شده: 1 | ناموفق: 0')
            ->assertSuccessful();

        $this->artisan('images:variants', ['--force' => true])
            ->expectsOutputToContain('ساخته‌شده: 2')
            ->assertSuccessful();
    }

    public function test_a_broken_image_is_reported_as_failed(): void
    {
        Storage::disk('public')->put('songs/covers/bad.jpg', 'خراب');
        Song::factory()->create(['cover_path' => 'songs/covers/bad.jpg']);

        $this->artisan('images:variants')
            ->expectsOutputToContain('ناموفق: 1')
            ->assertFailed();
    }
}
