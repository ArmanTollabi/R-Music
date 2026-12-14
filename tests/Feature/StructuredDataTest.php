<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\AlbumTrack;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use App\Support\Seo\Schema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StructuredDataTest extends TestCase
{
    use RefreshDatabase;

    /** همه‌ی بلوک‌های JSON-LD صفحه، به شکل آرایه؛ هر بلوک باید JSON معتبر باشد. */
    private function blocks(string $html): array
    {
        preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches);

        return array_map(function (string $json): array {
            $data = json_decode($json, true);
            $this->assertIsArray($data, 'JSON-LD نامعتبر است: '.$json);
            $this->assertSame('https://schema.org', $data['@context']);

            return $data;
        }, $matches[1]);
    }

    private function block(string $html, string $type): array
    {
        foreach ($this->blocks($html) as $block) {
            if ($block['@type'] === $type) {
                return $block;
            }
        }

        $this->fail("بلوک {$type} پیدا نشد.");
    }

    public function test_home_describes_the_website_and_its_search(): void
    {
        $site = $this->block($this->get(route('home'))->assertOk()->getContent(), 'WebSite');

        $this->assertSame(route('home'), $site['url']);
        $this->assertSame('fa', $site['inLanguage']);
        $this->assertSame(route('search.results').'?q={search_term_string}', $site['potentialAction']['target']['urlTemplate']);
        $this->assertSame('required name=search_term_string', $site['potentialAction']['query-input']);
    }

    public function test_song_page_has_a_music_recording_and_breadcrumbs(): void
    {
        $artist = Artist::factory()->create(['name' => 'خواننده‌ی تست']);
        $category = Category::factory()->create(['name' => 'پاپ']);
        $song = Song::factory()->create(['title' => 'آهنگ نمونه']);
        $song->artists()->attach($artist->id, ['position' => 1]);
        $song->categories()->attach($category->id);
        $song->likedBy()->attach(User::factory()->create()->id);

        $html = $this->get(route('songs.show', $song))->assertOk()->getContent();
        $recording = $this->block($html, 'MusicRecording');

        $this->assertSame('آهنگ نمونه', $recording['name']);
        $this->assertSame(route('songs.show', $song), $recording['url']);
        $this->assertSame('fa', $recording['inLanguage']);
        $this->assertSame('خواننده‌ی تست', $recording['byArtist'][0]['name']);
        $this->assertSame(route('artists.show', $artist), $recording['byArtist'][0]['url']);
        $this->assertSame(['پاپ'], $recording['genre']);
        $this->assertSame(1, $recording['interactionStatistic']['userInteractionCount']);
        $this->assertNotEmpty($recording['datePublished']);
        $this->assertTrue($recording['isAccessibleForFree']);

        $crumbs = $this->block($html, 'BreadcrumbList')['itemListElement'];

        $this->assertCount(3, $crumbs);
        $this->assertSame([1, 2, 3], array_column($crumbs, 'position'));
        $this->assertSame(route('home'), $crumbs[0]['item']);
        $this->assertSame(route('songs.index'), $crumbs[1]['item']);
        $this->assertSame('آهنگ نمونه', $crumbs[2]['name']);
    }

    public function test_instrumental_song_has_no_artist_language_or_empty_fields(): void
    {
        $song = Song::factory()->create(['cover_path' => null]);

        $recording = $this->block($this->get(route('songs.show', $song))->getContent(), 'MusicRecording');

        foreach (['byArtist', 'inLanguage', 'image', 'genre', 'interactionStatistic', 'description'] as $key) {
            $this->assertArrayNotHasKey($key, $recording);
        }
    }

    public function test_cover_becomes_an_absolute_image_url(): void
    {
        $song = Song::factory()->create(['cover_path' => 'covers/a.jpg']);

        $recording = $this->block($this->get(route('songs.show', $song))->getContent(), 'MusicRecording');

        $this->assertStringStartsWith('http', $recording['image']);
        $this->assertStringContainsString('covers/a.jpg', $recording['image']);
    }

    public function test_hostile_titles_cannot_break_out_of_the_script_tag(): void
    {
        $song = Song::factory()->create(['title' => '</script><script>alert(1)</script>', 'slug' => 'hostile']);

        $html = $this->get(route('songs.show', $song))->assertOk()->getContent();

        $this->assertStringNotContainsString('</script><script>alert(1)', $html);
        $this->assertSame('</script><script>alert(1)</script>', $this->block($html, 'MusicRecording')['name']);
    }

    public function test_album_lists_its_tracks_in_order(): void
    {
        $album = Album::factory()->create(['title' => 'آلبوم نمونه']);
        AlbumTrack::query()->create(['album_id' => $album->id, 'title' => 'دوم', 'position' => 2]);
        AlbumTrack::query()->create(['album_id' => $album->id, 'title' => 'اول', 'position' => 1]);

        $html = $this->get(route('albums.show', $album))->assertOk()->getContent();
        $data = $this->block($html, 'MusicAlbum');

        $this->assertSame('آلبوم نمونه', $data['name']);
        $this->assertSame(2, $data['numTracks']);
        $this->assertSame(['اول', 'دوم'], array_column($data['track'], 'name'));
        $this->assertSame([1, 2], array_column($data['track'], 'position'));
        $this->assertSame('MusicRecording', $data['track'][0]['@type']);
        $this->assertCount(3, $this->block($html, 'BreadcrumbList')['itemListElement']);
    }

    public function test_artist_page_is_a_music_group_with_a_short_description(): void
    {
        $artist = Artist::factory()->create(['name' => 'خواننده', 'bio' => '<p>زندگی‌نامه</p>', 'meta_description' => null]);

        $html = $this->get(route('artists.show', $artist))->assertOk()->getContent();
        $data = $this->block($html, 'MusicGroup');

        $this->assertSame('خواننده', $data['name']);
        $this->assertSame('زندگی‌نامه', $data['description']);
        $this->assertSame(route('artists.show', $artist), $data['url']);
        $this->assertCount(3, $this->block($html, 'BreadcrumbList')['itemListElement']);
    }

    public function test_public_playlist_lists_only_published_songs(): void
    {
        $owner = User::factory()->create(['name' => 'سازنده']);
        $playlist = Playlist::factory()->public()->create(['user_id' => $owner->id, 'title' => 'پلی‌لیست من']);
        $live = Song::factory()->create(['title' => 'منتشرشده']);
        $draft = Song::factory()->draft()->create(['title' => 'پیش‌نویس']);
        $playlist->songs()->attach($live->id, ['position' => 1]);
        $playlist->songs()->attach($draft->id, ['position' => 2]);

        $data = $this->block($this->get(route('playlists.show', $playlist))->assertOk()->getContent(), 'MusicPlaylist');

        $this->assertSame('پلی‌لیست من', $data['name']);
        $this->assertSame('سازنده', $data['author']['name']);
        $this->assertSame(1, $data['numTracks']);
        $this->assertSame(['منتشرشده'], array_column($data['track'], 'name'));
        $this->assertSame(route('songs.show', $live), $data['track'][0]['url']);
    }

    public function test_private_playlist_has_no_structured_data(): void
    {
        $owner = User::factory()->create();
        $playlist = Playlist::factory()->private()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)->get(route('playlists.show', $playlist))
            ->assertOk()
            ->assertDontSee('application/ld+json', false);
    }

    public function test_sub_category_breadcrumbs_include_the_parent(): void
    {
        $parent = Category::factory()->create(['name' => 'والد']);
        $child = Category::factory()->create(['name' => 'فرزند', 'parent_id' => $parent->id]);

        $html = $this->get(route('categories.show', $child))->assertOk()->getContent();
        $crumbs = $this->block($html, 'BreadcrumbList')['itemListElement'];

        $this->assertSame(['خانه', 'دسته‌بندی‌ها', 'والد', 'فرزند'], array_column($crumbs, 'name'));
        $this->assertSame('CollectionPage', $this->block($html, 'CollectionPage')['@type']);
    }

    public function test_root_category_breadcrumbs_have_no_parent_step(): void
    {
        $category = Category::factory()->create(['name' => 'ریشه']);

        $crumbs = $this->block($this->get(route('categories.show', $category))->getContent(), 'BreadcrumbList')['itemListElement'];

        $this->assertSame(['خانه', 'دسته‌بندی‌ها', 'ریشه'], array_column($crumbs, 'name'));
    }

    public function test_long_playlists_are_capped_but_keep_the_real_count(): void
    {
        $playlist = Playlist::factory()->public()->make(['slug' => 'p', 'title' => 'بلند']);
        $songs = collect(range(1, 55))->map(
            fn (int $i) => Song::factory()->make(['slug' => "s{$i}", 'title' => "آهنگ {$i}"])->setRelation('artists', collect()),
        );

        $block = Schema::forPlaylist($playlist, $songs)[0];

        $this->assertSame(55, $block['numTracks']);
        $this->assertCount(50, $block['track']);
    }
}
