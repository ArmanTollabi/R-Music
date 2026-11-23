<?php

namespace Tests\Feature\Admin;

use App\Enums\AudioQuality;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** نام اصلی فایل آهنگ بعد از آپلود تغییر نمی‌کند. */
class AudioFilenameTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');

        $this->author = User::factory()->create();
        $this->author->forceFill(['role' => Role::Author->value])->save();
    }

    private function upload(string $name): string
    {
        return $this->actingAs($this->author)
            ->postJson('/admin/uploads/audio', ['audio' => UploadedFile::fake()->create($name, 300, 'audio/mpeg')])
            ->assertOk()
            ->json('token');
    }

    private function createSong(array $files): Song
    {
        $this->actingAs($this->author)->post('/admin/songs', array_merge([
            'title' => 'آهنگ نام‌دار',
            'categories' => [Category::factory()->create()->id],
            'status' => 'published',
        ], $files))->assertSessionHasNoErrors();

        return Song::query()->latest('id')->firstOrFail()->load('files');
    }

    public function test_stored_file_keeps_the_original_name(): void
    {
        $song = $this->createSong(['file_320_token' => $this->upload('My Song - Final.mp3')]);

        $file = $song->fileFor(AudioQuality::Kbps320);

        $this->assertSame('My Song - Final.mp3', basename($file->path));
        $this->assertSame('songs/audio/'.$song->id.'/320/My Song - Final.mp3', $file->path);
        Storage::disk('public')->assertExists($file->path);
    }

    public function test_persian_names_are_kept(): void
    {
        $song = $this->createSong(['file_128_token' => $this->upload('آهنگ من (نسخه ۱).mp3')]);

        $this->assertSame('آهنگ من (نسخه ۱).mp3', basename($song->fileFor(AudioQuality::Kbps128)->path));
    }

    public function test_both_qualities_can_have_the_same_name_without_clashing(): void
    {
        $song = $this->createSong([
            'file_128_token' => $this->upload('same.mp3'),
            'file_320_token' => $this->upload('same.mp3'),
        ]);

        $this->assertSame('same.mp3', basename($song->fileFor(AudioQuality::Kbps128)->path));
        $this->assertSame('same.mp3', basename($song->fileFor(AudioQuality::Kbps320)->path));
        $this->assertNotSame($song->fileFor(AudioQuality::Kbps128)->path, $song->fileFor(AudioQuality::Kbps320)->path);
        Storage::disk('public')->assertExists($song->fileFor(AudioQuality::Kbps128)->path);
        Storage::disk('public')->assertExists($song->fileFor(AudioQuality::Kbps320)->path);
    }

    public function test_dangerous_names_are_sanitized(): void
    {
        $token = $this->upload('../../evil<script>.php.mp3');
        $song = $this->createSong(['file_320_token' => $token]);

        $path = $song->fileFor(AudioQuality::Kbps320)->path;

        $this->assertStringStartsWith('songs/audio/'.$song->id.'/320/', $path);
        $this->assertStringNotContainsString('..', $path);
        $this->assertStringNotContainsString('<', $path);
        $this->assertStringEndsWith('.mp3', $path);
    }

    public function test_replacing_with_the_same_name_keeps_one_working_file(): void
    {
        $song = $this->createSong(['file_320_token' => $this->upload('track.mp3')]);
        $path = $song->fileFor(AudioQuality::Kbps320)->path;

        $this->actingAs($this->author)->put(route('admin.songs.update', $song), [
            'title' => $song->title,
            'categories' => $song->categories()->pluck('categories.id')->all(),
            'status' => 'published',
            'file_320_token' => $this->upload('track.mp3'),
        ])->assertSessionHasNoErrors();

        $song->refresh()->load('files');

        $this->assertCount(1, $song->files);
        $this->assertSame($path, $song->files->first()->path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_replacing_with_a_different_name_removes_the_old_file(): void
    {
        $song = $this->createSong(['file_320_token' => $this->upload('old.mp3')]);
        $old = $song->fileFor(AudioQuality::Kbps320)->path;

        $this->actingAs($this->author)->put(route('admin.songs.update', $song), [
            'title' => $song->title,
            'categories' => $song->categories()->pluck('categories.id')->all(),
            'status' => 'published',
            'file_320_token' => $this->upload('new.mp3'),
        ])->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing($old);
        $this->assertSame('new.mp3', basename($song->fresh()->load('files')->files->first()->path));
    }

    public function test_download_uses_the_original_file_name(): void
    {
        $song = $this->createSong(['file_320_token' => $this->upload('Original Name.mp3')]);

        $response = $this->get(route('songs.download', [$song, 320]))->assertOk();

        $this->assertStringContainsString('Original Name.mp3', $response->headers->get('content-disposition'));
    }

    public function test_legacy_random_file_names_download_with_the_song_title(): void
    {
        $song = Song::factory()->create(['title' => 'عنوان قدیمی']);
        Storage::disk('public')->put('songs/audio/'.$song->id.'/320-abcd1234.mp3', 'x');
        $song->files()->create(['quality' => 320, 'path' => 'songs/audio/'.$song->id.'/320-abcd1234.mp3', 'size_bytes' => 1]);

        $header = $this->get(route('songs.download', [$song, 320]))->assertOk()->headers->get('content-disposition');

        $this->assertStringContainsString('[320].mp3', rawurldecode($header));
    }

    public function test_temporary_token_rules_still_block_traversal_and_foreign_files(): void
    {
        $other = User::factory()->create();
        $other->forceFill(['role' => Role::Author->value])->save();
        $foreign = $this->actingAs($other)
            ->postJson('/admin/uploads/audio', ['audio' => UploadedFile::fake()->create('x.mp3', 10, 'audio/mpeg')])
            ->json('token');

        $this->actingAs($this->author)->post('/admin/songs', [
            'title' => 'ت',
            'categories' => [Category::factory()->create()->id],
            'status' => 'published',
            'file_320_token' => $foreign,
        ])->assertSessionHasErrors('file_320_token');

        $this->post('/admin/songs', [
            'title' => 'ت',
            'categories' => [Category::factory()->create()->id],
            'status' => 'published',
            'file_320_token' => 'tmp/'.$this->author->id.'/../../.env',
        ])->assertSessionHasErrors('file_320_token');
    }
}
