<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Song;
use App\Services\ImageVariants;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CoverVariantsTest extends TestCase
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

    public function test_cover_with_variants_gets_a_srcset_and_the_320_src(): void
    {
        $path = UploadedFile::fake()->image('c.jpg', 800, 800)->store('songs/covers', 'public');
        app(ImageVariants::class)->generate($path);
        $song = Song::factory()->create(['cover_path' => $path]);
        $base = pathinfo($path, PATHINFO_FILENAME);

        $html = (string) $this->blade('<x-site.cover :model="$m" />', ['m' => $song]);

        $this->assertStringContainsString($base.'-320.webp"', $html);
        $this->assertMatchesRegularExpression('/srcset="[^"]*'.$base.'-160\.webp 160w, [^"]*'.$base.'-320\.webp 320w, [^"]*'.$base.'-640\.webp 640w"/', $html);
        $this->assertStringContainsString('sizes="240px"', $html);
        $this->assertStringContainsString('loading="lazy"', $html);
    }

    public function test_hero_cover_passes_its_own_sizes(): void
    {
        $path = UploadedFile::fake()->image('c.jpg', 800, 800)->store('songs/covers', 'public');
        app(ImageVariants::class)->generate($path);
        $song = Song::factory()->create(['cover_path' => $path]);

        $this->blade('<x-site.cover :model="$m" :lazy="false" sizes="288px" />', ['m' => $song])
            ->assertSee('sizes="288px"', false)
            ->assertDontSee('loading="lazy"', false);
    }

    public function test_cover_without_variants_falls_back_to_the_original_without_srcset(): void
    {
        $path = UploadedFile::fake()->image('c.jpg', 800, 800)->store('songs/covers', 'public');
        $song = Song::factory()->create(['cover_path' => $path]);

        $this->blade('<x-site.cover :model="$m" />', ['m' => $song])
            ->assertSee('src="'.$song->coverUrl().'"', false)
            ->assertDontSee('srcset', false);
    }

    public function test_artist_photo_uses_variants_too(): void
    {
        $path = UploadedFile::fake()->image('p.jpg', 800, 800)->store('artists', 'public');
        app(ImageVariants::class)->generate($path);
        $artist = Artist::factory()->create(['photo_path' => $path]);

        $this->blade('<x-site.cover :model="$m" />', ['m' => $artist])
            ->assertSee(pathinfo($path, PATHINFO_FILENAME).'-160.webp 160w', false);
    }
}
