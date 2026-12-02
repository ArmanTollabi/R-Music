<?php

namespace Tests\Feature;

use App\Models\Playlist;
use App\Models\Song;
use App\Models\SongFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlaylistPlayerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function songWithFile(string $title): Song
    {
        $song = Song::factory()->create(['title' => $title]);
        $song->files()->create(['quality' => 320, 'path' => 'songs/'.$song->id.'/320.mp3', 'size_bytes' => 1024]);

        return $song;
    }

    public function test_player_queue_contains_playable_songs_in_order(): void
    {
        $playlist = Playlist::factory()->public()->create();
        $b = $this->songWithFile('آهنگ دوم');
        $a = $this->songWithFile('آهنگ اول');
        $noFile = Song::factory()->create(['title' => 'بدون فایل']);
        $playlist->songs()->attach($b->id, ['position' => 2]);
        $playlist->songs()->attach($a->id, ['position' => 1]);
        $playlist->songs()->attach($noFile->id, ['position' => 3]);

        $response = $this->get(route('playlists.show', $playlist))->assertOk()->assertSee('data-playlist-player', false);

        $tracks = $response->viewData('tracks');
        $this->assertSame([$a->id, $b->id], array_column($tracks, 'id'));
        $this->assertSame(route('songs.stream', [$a, 320]), $tracks[0]['src']);
        $this->assertSame([$a->id => 0, $b->id => 1], $response->viewData('indexById'));
        $response->assertSee('data-index="0"', false)->assertSee('data-index="1"', false)->assertSee('بدون فایل');
    }

    public function test_player_is_hidden_when_nothing_is_playable(): void
    {
        $playlist = Playlist::factory()->public()->create();
        $playlist->songs()->attach(Song::factory()->create()->id, ['position' => 1]);

        $this->get(route('playlists.show', $playlist))->assertOk()->assertDontSee('data-playlist-player', false);
    }

    public function test_queue_excludes_unpublished_songs(): void
    {
        $playlist = Playlist::factory()->public()->create();
        $live = $this->songWithFile('زنده');
        $draft = $this->songWithFile('پیش‌نویس');
        $draft->forceFill(['published_at' => null])->save();
        $playlist->songs()->attach($live->id, ['position' => 1]);
        $playlist->songs()->attach($draft->id, ['position' => 2]);

        $response = $this->get(route('playlists.show', $playlist))->assertOk();

        $this->assertSame([$live->id], array_column($response->viewData('tracks'), 'id'));
    }
}
