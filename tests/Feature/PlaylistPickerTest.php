<?php

namespace Tests\Feature;

use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use App\Services\PlaylistService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlaylistPickerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_song_page_shows_picker_for_users_and_login_link_for_guests(): void
    {
        $song = Song::factory()->create();

        $this->get(route('songs.show', $song))->assertOk()
            ->assertSee(__('site.playlists.picker_login'))
            ->assertDontSee('id="playlist-picker"', false);

        $html = $this->actingAs(User::factory()->create())->get(route('songs.show', $song))->assertOk()
            ->assertSee('data-picker-open', false)
            ->assertSee('id="playlist-picker"', false)
            ->assertSee('id="playlist-form-modal"', false)
            ->getContent();

        $this->assertSame(1, substr_count($html, 'id="image-crop-modal"'));
    }

    public function test_picker_requires_login_and_published_song(): void
    {
        $song = Song::factory()->create();
        $this->getJson(route('dashboard.playlists.picker', $song))->assertUnauthorized();

        $draft = Song::factory()->draft()->create();
        $this->actingAs(User::factory()->create())->getJson(route('dashboard.playlists.picker', $draft))->assertNotFound();
    }

    public function test_picker_lists_only_own_playlists_with_state(): void
    {
        $user = User::factory()->create();
        $song = Song::factory()->create();
        $with = Playlist::factory()->create(['user_id' => $user->id, 'title' => 'دارای آهنگ']);
        Playlist::factory()->create(['user_id' => $user->id, 'title' => 'بدون آهنگ']);
        Playlist::factory()->create(['title' => 'مال دیگری']);
        app(PlaylistService::class)->addSong($with, $song);

        $response = $this->actingAs($user)->getJson(route('dashboard.playlists.picker', $song))->assertOk()->assertJsonPath('count', 2);
        $html = $response->json('html');

        $this->assertStringContainsString('دارای آهنگ', $html);
        $this->assertStringContainsString('بدون آهنگ', $html);
        $this->assertStringNotContainsString('مال دیگری', $html);
        $this->assertSame(1, substr_count($html, 'aria-pressed="true"'));
        $this->assertSame(1, substr_count($html, 'aria-pressed="false"'));
    }

    public function test_picker_empty_for_user_without_playlists(): void
    {
        $this->actingAs(User::factory()->create())->getJson(route('dashboard.playlists.picker', Song::factory()->create()))
            ->assertOk()->assertJsonPath('count', 0)->assertJsonPath('html', '');
    }

    public function test_add_song_to_own_playlist(): void
    {
        $user = User::factory()->create();
        $song = Song::factory()->create();
        $playlist = Playlist::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->postJson(route('dashboard.playlists.songs.store', [$playlist, $song]))
            ->assertOk()->assertJsonPath('added', true)->assertJsonPath('count', 1);
        $this->postJson(route('dashboard.playlists.songs.store', [$playlist, $song]))
            ->assertOk()->assertJsonPath('added', false)->assertJsonPath('count', 1);
        $this->assertDatabaseCount('playlist_song', 1);
    }

    public function test_cannot_add_to_someone_elses_playlist_or_add_draft(): void
    {
        $user = User::factory()->create();
        $song = Song::factory()->create();
        $others = Playlist::factory()->create();
        $mine = Playlist::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->postJson(route('dashboard.playlists.songs.store', [$others, $song]))->assertForbidden();
        $this->postJson(route('dashboard.playlists.songs.store', [$mine, Song::factory()->draft()->create()]))
            ->assertUnprocessable()->assertJsonValidationErrors('song');
        $this->assertDatabaseCount('playlist_song', 0);
    }

    public function test_guest_cannot_add(): void
    {
        $this->postJson(route('dashboard.playlists.songs.store', [Playlist::factory()->create(), Song::factory()->create()]))->assertUnauthorized();
    }

    public function test_store_response_contains_slug_for_the_new_playlist_flow(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('dashboard.playlists.store'), ['title' => 'تازه', 'visibility' => 'private'])
            ->assertCreated()->assertJsonStructure(['playlist' => ['slug']]);
    }
}
