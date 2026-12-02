<?php

namespace Tests\Feature;

use App\Models\Playlist;
use App\Models\Song;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlaylistTrackListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_public_playlist_renders_the_track_list_with_play_status_and_count(): void
    {
        $playlist = Playlist::factory()->public()->create();
        $songs = Song::factory()->count(2)->create();
        foreach ($songs as $i => $song) {
            $song->files()->create(['quality' => 128, 'path' => 'songs/'.$song->id.'/128.mp3', 'size_bytes' => 1024]);
            $playlist->songs()->attach($song->id, ['position' => $i + 1]);
        }

        $html = $this->get(route('playlists.show', $playlist))->assertOk()
            ->assertSee('class="card pl-tracks"', false)
            ->assertSee(__('site.playlists.status_playing'))
            ->assertSee(__('site.playlists.status_paused'))
            ->assertSee(__('site.playlists.songs_count_chip', ['count' => '۲']))
            ->getContent();

        $this->assertSame(2, substr_count($html, 'data-playlist-track'));
        $this->assertSame(2, substr_count($html, 'data-track-play'));
        $this->assertStringContainsString('aria-pressed="false"', $html);
    }

    public function test_songs_without_audio_have_a_static_number_and_no_play_button(): void
    {
        $playlist = Playlist::factory()->public()->create();
        $playlist->songs()->attach(Song::factory()->create()->id, ['position' => 1]);

        $html = $this->get(route('playlists.show', $playlist))->assertOk()->getContent();

        $this->assertStringContainsString('pl-track__control--static', $html);
        $this->assertStringNotContainsString('data-track-play', $html);
    }
}
