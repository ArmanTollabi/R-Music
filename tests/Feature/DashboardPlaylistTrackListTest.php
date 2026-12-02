<?php

namespace Tests\Feature;

use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardPlaylistTrackListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_dashboard_playlist_page_lists_songs_as_rows_with_play_and_remove(): void
    {
        $user = User::factory()->create();
        $playlist = Playlist::factory()->create(['user_id' => $user->id]);
        $withAudio = Song::factory()->create();
        $withAudio->files()->create(['quality' => 320, 'path' => 'songs/'.$withAudio->id.'/320.mp3', 'size_bytes' => 1024]);
        $silent = Song::factory()->create();
        $playlist->songs()->attach($withAudio->id, ['position' => 1]);
        $playlist->songs()->attach($silent->id, ['position' => 2]);

        $response = $this->actingAs($user)->get(route('dashboard.playlists.show', $playlist))->assertOk();
        $html = $response->getContent();

        $this->assertSame(2, substr_count($html, 'data-playlist-song-remove'));
        $this->assertSame(1, substr_count($html, 'data-track-play'));
        $this->assertSame([$withAudio->id => 0], $response->viewData('indexById'));
        $this->assertStringContainsString('data-playlist-songs-count', $html);
        $this->assertStringContainsString(route('dashboard.playlists.songs.destroy', [$playlist, $withAudio]), $html);
        $this->assertStringContainsString('data-confirm-variant="danger"', $html);
    }

    public function test_empty_dashboard_playlist_shows_the_empty_note(): void
    {
        $user = User::factory()->create();
        $playlist = Playlist::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->get(route('dashboard.playlists.show', $playlist))->assertOk()
            ->assertSee(__('site.playlists.songs_empty'));
    }
}
