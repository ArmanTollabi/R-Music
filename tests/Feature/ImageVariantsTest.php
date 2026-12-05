<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ImageVariants;
use App\Services\PublicFileStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageVariantsTest extends TestCase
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

    private function width(string $path): int
    {
        return getimagesizefromstring(Storage::disk('public')->get($path))[0];
    }

    public function test_paths_follow_the_naming_convention(): void
    {
        $variants = new ImageVariants();

        $this->assertSame('songs/covers/abc-320.webp', $variants->pathFor('songs/covers/abc.jpg', 320));
        $this->assertSame('abc-160.webp', $variants->pathFor('abc.png', 160));
        $this->assertTrue($variants->isImage('a/b.JPG'));
        $this->assertFalse($variants->isImage('songs/1/track.mp3'));
    }

    public function test_generates_three_webp_variants_next_to_the_original(): void
    {
        $path = UploadedFile::fake()->image('c.jpg', 800, 800)->store('songs/covers', 'public');
        $variants = new ImageVariants();

        $this->assertFalse($variants->has($path));
        $this->assertTrue($variants->generate($path));
        $this->assertTrue($variants->has($path));

        foreach ([160, 320, 640] as $width) {
            $this->assertSame($width, $this->width($variants->pathFor($path, $width)));
        }

        Storage::disk('public')->assertExists($path);
    }

    public function test_small_images_are_never_enlarged(): void
    {
        $path = UploadedFile::fake()->image('s.jpg', 200, 200)->store('songs/covers', 'public');
        $variants = new ImageVariants();

        $this->assertTrue($variants->generate($path));
        $this->assertSame(160, $this->width($variants->pathFor($path, 160)));
        $this->assertSame(200, $this->width($variants->pathFor($path, 320)));
        $this->assertSame(200, $this->width($variants->pathFor($path, 640)));
    }

    public function test_non_images_and_broken_files_are_rejected_without_exceptions(): void
    {
        Storage::disk('public')->put('songs/covers/fake.jpg', 'این تصویر نیست');
        Storage::disk('public')->put('songs/1/a.mp3', 'audio');
        $variants = new ImageVariants();

        $this->assertFalse($variants->generate('songs/covers/fake.jpg'));
        $this->assertFalse($variants->generate('songs/1/a.mp3'));
        $this->assertFalse($variants->generate('songs/covers/missing.jpg'));
        $this->assertFalse($variants->has('songs/covers/fake.jpg'));
    }

    public function test_delete_removes_every_variant(): void
    {
        $path = UploadedFile::fake()->image('c.jpg', 800, 800)->store('songs/covers', 'public');
        $variants = new ImageVariants();
        $variants->generate($path);

        $variants->delete($path);

        $this->assertFalse($variants->has($path));
        Storage::disk('public')->assertMissing($variants->pathFor($path, 160));
        Storage::disk('public')->assertMissing($variants->pathFor($path, 640));
    }

    public function test_saving_an_upload_creates_variants_and_replacing_it_removes_the_old_ones(): void
    {
        $user = User::factory()->create();
        $files = app(PublicFileStorage::class);
        $variants = app(ImageVariants::class);

        $first = $files->replace($files->storeTemporary(UploadedFile::fake()->image('a.jpg', 800, 800), $user), null, 'songs/covers', $user);

        $this->assertTrue($variants->has($first));

        $second = $files->replace($files->storeTemporary(UploadedFile::fake()->image('b.jpg', 800, 800), $user), $first, 'songs/covers', $user);

        $this->assertNotSame($first, $second);
        $this->assertTrue($variants->has($second));
        $this->assertFalse($variants->has($first));
        Storage::disk('public')->assertMissing($first);
    }

    public function test_removing_or_deleting_an_image_removes_its_variants_and_audio_is_untouched(): void
    {
        $user = User::factory()->create();
        $files = app(PublicFileStorage::class);
        $variants = app(ImageVariants::class);

        $path = $files->replace($files->storeTemporary(UploadedFile::fake()->image('a.jpg', 800, 800), $user), null, 'songs/covers', $user);

        $this->assertNull($files->replace(null, $path, 'songs/covers', $user, true));
        $this->assertFalse($variants->has($path));

        Storage::disk('public')->put('songs/1/a.mp3', 'audio');
        $files->delete('songs/1/a.mp3');
        Storage::disk('public')->assertMissing('songs/1/a.mp3');
    }
}
