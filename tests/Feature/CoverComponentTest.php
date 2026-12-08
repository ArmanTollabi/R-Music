<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Playlist;
use App\Models\Song;
use App\View\Components\Site\Cover;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoverComponentTest extends TestCase
{
    use RefreshDatabase;

    public function test_cover_with_an_image_renders_a_lazy_img(): void
    {
        $song = Song::factory()->create(['cover_path' => 'songs/covers/a.jpg']);

        $this->blade('<x-site.cover :model="$m" />', ['m' => $song])
            ->assertSee('<img src="'.$song->coverUrl().'"', false)
            ->assertSee('width="320" height="320"', false)
            ->assertSee('loading="lazy"', false)
            ->assertSee('decoding="async"', false)
            ->assertDontSee('srcset', false)
            ->assertDontSee('cover-art', false);
    }

    public function test_hero_cover_is_eager_and_has_an_alt(): void
    {
        $song = Song::factory()->create(['title' => 'عنوان', 'cover_path' => 'songs/covers/a.jpg']);

        $this->blade('<x-site.cover :model="$m" :alt="$m->title" :lazy="false" />', ['m' => $song])
            ->assertSee('alt="عنوان"', false)
            ->assertDontSee('loading="lazy"', false);
    }

    public function test_missing_image_renders_a_decorative_placeholder_without_img(): void
    {
        $song = Song::factory()->create(['cover_path' => null]);
        $tone = $song->getKey() % Cover::TONES;

        $this->blade('<x-site.cover :model="$m" />', ['m' => $song])
            ->assertSee('class="cover-art cover-art--song cover-tone-'.$tone.'" aria-hidden="true"', false)
            ->assertDontSee('<img', false);
    }

    public function test_every_kind_has_its_own_icon_class(): void
    {
        $models = [
            'song' => Song::factory()->create(['cover_path' => null]),
            'album' => Album::factory()->create(['cover_path' => null]),
            'playlist' => Playlist::factory()->create(['cover_path' => null]),
            'artist' => Artist::factory()->create(['photo_path' => null]),
            'category' => Category::factory()->create(['cover_path' => null]),
        ];

        foreach ($models as $kind => $model) {
            $this->blade('<x-site.cover :model="$m" />', ['m' => $model])
                ->assertSee("cover-art--{$kind}", false);
        }
    }

    public function test_artist_uses_the_photo_not_a_cover(): void
    {
        $artist = Artist::factory()->create(['photo_path' => 'artists/p.jpg']);

        $this->blade('<x-site.cover :model="$m" />', ['m' => $artist])
            ->assertSee($artist->photoUrl(), false);
    }

    public function test_tone_is_stable_and_within_range(): void
    {
        $song = Song::factory()->create(['cover_path' => null]);

        $first = (new Cover($song))->tone;

        $this->assertSame($first, (new Cover($song))->tone);
        $this->assertGreaterThanOrEqual(0, $first);
        $this->assertLessThan(Cover::TONES, $first);
    }

    public function test_every_tone_class_exists_in_the_stylesheet(): void
    {
        $css = (string) file_get_contents(resource_path('css/cover.css'));

        for ($tone = 0; $tone < Cover::TONES; $tone++) {
            $this->assertStringContainsString(".cover-tone-{$tone} ", $css);
        }
    }

    public function test_cards_and_heroes_use_the_placeholder_when_there_is_no_cover(): void
    {
        $song = Song::factory()->create(['cover_path' => null]);

        $this->get(route('songs.show', $song))->assertOk()->assertSee('cover-art--song', false);
        $this->get(route('home'))->assertOk();
        $this->get(route('songs.index'))->assertOk()->assertSee('cover-art--song', false);

        $artist = Artist::factory()->create(['photo_path' => null]);
        $this->get(route('artists.show', $artist))->assertOk()->assertSee('cover-art--artist', false);

        $album = Album::factory()->create(['cover_path' => null]);
        $this->get(route('albums.show', $album))->assertOk()->assertSee('cover-art--album', false);
    }
}
