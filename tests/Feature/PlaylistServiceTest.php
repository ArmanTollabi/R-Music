<?php

namespace Tests\Feature;

use App\Enums\PlaylistVisibility;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use App\Services\PlaylistService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PlaylistServiceTest extends TestCase
{
    use RefreshDatabase;

    private PlaylistService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->service = app(PlaylistService::class);
    }

    public function test_create_trims_and_defaults_to_private(): void
    {
        $user = User::factory()->create();

        $playlist = $this->service->create($user, ['title' => 'رانندگی', 'description' => '   ']);

        $this->assertSame($user->id, $playlist->user_id);
        $this->assertNull($playlist->description);
        $this->assertSame(PlaylistVisibility::Private, $playlist->visibility);
    }

    public function test_create_with_public_visibility_and_invalid_value(): void
    {
        $user = User::factory()->create();

        $this->assertTrue($this->service->create($user, ['title' => 'الف', 'visibility' => 'public'])->isPublic());
        $this->assertFalse($this->service->create($user, ['title' => 'ب', 'visibility' => 'hack'])->isPublic());
    }

    public function test_create_promotes_temporary_cover_only_for_owner(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $files = app(\App\Services\PublicFileStorage::class);
        $token = $files->storeTemporary(UploadedFile::fake()->image('c.jpg', 200, 200), $user);

        $stolen = $this->service->create($other, ['title' => 'دزدی', 'cover_token' => $token]);
        $this->assertNull($stolen->cover_path);

        $playlist = $this->service->create($user, ['title' => 'با کاور', 'cover_token' => $token]);
        $this->assertNotNull($playlist->cover_path);
        $this->assertStringStartsWith('playlists/', $playlist->cover_path);
        Storage::disk('public')->assertExists($playlist->cover_path);
    }

    public function test_playlist_limit_per_user(): void
    {
        $user = User::factory()->create();
        Playlist::factory()->count(PlaylistService::MAX_PLAYLISTS)->create(['user_id' => $user->id]);

        $this->expectException(ValidationException::class);
        $this->service->create($user, ['title' => 'یکی بیشتر']);
    }

    public function test_update_changes_fields_and_can_remove_cover(): void
    {
        $user = User::factory()->create();
        $files = app(\App\Services\PublicFileStorage::class);
        $token = $files->storeTemporary(UploadedFile::fake()->image('c.jpg', 200, 200), $user);
        $playlist = $this->service->create($user, ['title' => 'قدیمی', 'cover_token' => $token]);
        $old = $playlist->cover_path;

        $this->service->update($playlist, ['title' => 'جدید', 'description' => 'توضیح', 'visibility' => 'public']);
        $playlist->refresh();
        $this->assertSame('جدید', $playlist->title);
        $this->assertSame('توضیح', $playlist->description);
        $this->assertTrue($playlist->isPublic());
        $this->assertSame($old, $playlist->cover_path);

        $this->service->update($playlist, ['title' => 'جدید'], removeCover: true);
        $this->assertNull($playlist->fresh()->cover_path);
        Storage::disk('public')->assertMissing($old);
    }

    public function test_delete_removes_cover_and_rows(): void
    {
        $user = User::factory()->create();
        $files = app(\App\Services\PublicFileStorage::class);
        $token = $files->storeTemporary(UploadedFile::fake()->image('c.jpg', 200, 200), $user);
        $playlist = $this->service->create($user, ['title' => 'حذفی', 'cover_token' => $token]);
        $path = $playlist->cover_path;

        $this->service->delete($playlist);

        $this->assertDatabaseCount('playlists', 0);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_add_song_appends_in_order_and_is_idempotent(): void
    {
        $playlist = Playlist::factory()->create();
        [$a, $b] = [Song::factory()->create(), Song::factory()->create()];

        $this->assertTrue($this->service->addSong($playlist, $a));
        $this->assertTrue($this->service->addSong($playlist, $b));
        $this->assertFalse($this->service->addSong($playlist, $a));

        $this->assertSame([$a->id, $b->id], $playlist->songs()->pluck('songs.id')->all());
        $this->assertSame([1, 2], $playlist->songs()->get()->pluck('pivot.position')->all());
    }

    public function test_add_unpublished_song_is_rejected(): void
    {
        $playlist = Playlist::factory()->create();

        $this->expectException(ValidationException::class);
        $this->service->addSong($playlist, Song::factory()->draft()->create());
    }

    public function test_remove_song(): void
    {
        $playlist = Playlist::factory()->create();
        $song = Song::factory()->create();
        $this->service->addSong($playlist, $song);

        $this->assertTrue($this->service->removeSong($playlist, $song));
        $this->assertFalse($this->service->removeSong($playlist, $song));
        $this->assertDatabaseCount('playlist_song', 0);
    }

    public function test_for_picker_flags_playlists_containing_song_and_scopes_to_user(): void
    {
        $user = User::factory()->create();
        $song = Song::factory()->create();
        $with = Playlist::factory()->create(['user_id' => $user->id]);
        $without = Playlist::factory()->create(['user_id' => $user->id]);
        Playlist::factory()->create(); // مال کاربر دیگر
        $this->service->addSong($with, $song);
        $this->service->addSong($with, Song::factory()->create());

        $list = $this->service->forPicker($user, $song)->keyBy('id');

        $this->assertCount(2, $list);
        $this->assertTrue((bool) $list[$with->id]->has_song);
        $this->assertFalse((bool) $list[$without->id]->has_song);
        $this->assertSame(2, $list[$with->id]->songs_count);
    }
}
