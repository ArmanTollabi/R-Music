<?php

namespace Tests\Feature;

use App\Enums\AudioQuality;
use App\Models\Song;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SongAndRadioPlayerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function songWithFiles(array $qualities = [128, 320]): Song
    {
        $song = Song::factory()->create();
        foreach ($qualities as $quality) {
            $song->files()->create(['quality' => $quality, 'path' => 'songs/'.$song->id.'/'.$quality.'.mp3', 'size_bytes' => 2048]);
        }

        return $song;
    }

    public function test_song_page_uses_global_player_button_with_128_preview_and_no_native_audio(): void
    {
        $song = $this->songWithFiles();

        $response = $this->get(route('songs.show', $song))->assertOk()
            ->assertSee('data-song-play', false)
            ->assertDontSee('<audio', false);

        $html = $response->getContent();
        preg_match('/data-song-play[\s\S]*?data-track="([^"]*)"/', $html, $match);
        $track = json_decode(html_entity_decode($match[1]), true);

        $this->assertSame($song->id, $track['id']);
        $this->assertSame(route('songs.stream', [$song, AudioQuality::Kbps128->value]), $track['src']);
        $this->assertSame(route('songs.show', $song), $track['url']);
    }

    public function test_song_page_falls_back_to_any_file_and_hides_player_without_files(): void
    {
        $only320 = $this->songWithFiles([320]);
        $this->get(route('songs.show', $only320))->assertOk()->assertSee('data-song-play', false);

        $none = Song::factory()->create();
        $this->get(route('songs.show', $none))->assertOk()->assertDontSee('data-song-play', false);
    }

    public function test_song_page_keeps_download_buttons(): void
    {
        $song = $this->songWithFiles();

        $this->get(route('songs.show', $song))->assertOk()
            ->assertSee(route('songs.download', [$song, 128]), false)
            ->assertSee(route('songs.download', [$song, 320]), false);
    }

    public function test_radio_page_has_source_for_the_engine_and_no_own_audio(): void
    {
        $this->get(route('radio'))->assertOk()
            ->assertSee('data-radio', false)
            ->assertSee('data-source-url="'.route('radio').'"', false)
            ->assertSee('data-url="'.route('radio.next').'"', false)
            ->assertDontSee('data-radio-audio', false);
    }

    public function test_radio_next_keeps_the_player_track_shape(): void
    {
        $song = $this->songWithFiles([320]);

        $this->getJson(route('radio.next'))->assertOk()
            ->assertExactJson([
                'id' => $song->id,
                'title' => $song->title,
                'artists' => [],
                'url' => route('songs.show', $song),
                'cover' => $song->coverUrl(),
                'src' => route('songs.stream', [$song, 320]),
                'listen' => route('songs.listens', $song),
                'thumb' => \App\Support\PlayerTrack::thumbUrl($song),
                'liked' => false,
                'like_url' => route('songs.like', $song),
                'unlike_url' => route('songs.unlike', $song),
            ]);
    }
}
