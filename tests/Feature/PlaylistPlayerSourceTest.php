<?php

namespace Tests\Feature;

use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlaylistPlayerSourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function playlistWithPlayableSong(?User $owner = null, bool $public = true): Playlist
    {
        $playlist = Playlist::factory()->create(array_filter([
            'user_id' => $owner?->id,
            'visibility' => $public ? 'public' : 'private',
        ]));
        $song = Song::factory()->create();
        $song->files()->create(['quality' => 320, 'path' => 'songs/'.$song->id.'/320.mp3', 'size_bytes' => 1024]);
        $playlist->songs()->attach($song->id, ['position' => 1]);

        return $playlist;
    }

    public function test_public_player_carries_source_for_the_global_engine_and_has_no_own_audio_element(): void
    {
        $playlist = $this->playlistWithPlayableSong();

        $this->get(route('playlists.show', $playlist))
            ->assertOk()
            ->assertSee('data-source-key="playlist:'.$playlist->id.'"', false)
            ->assertSee('data-source-url="'.route('playlists.show', $playlist).'"', false)
            ->assertDontSee('data-pl-audio', false);
    }

    public function test_dashboard_player_carries_the_same_source_key(): void
    {
        $owner = User::factory()->create();
        $playlist = $this->playlistWithPlayableSong($owner, false);

        $this->actingAs($owner)->get(route('dashboard.playlists.show', $playlist))
            ->assertOk()
            ->assertSee('data-source-key="playlist:'.$playlist->id.'"', false)
            ->assertDontSee('data-pl-audio', false);
    }
}
