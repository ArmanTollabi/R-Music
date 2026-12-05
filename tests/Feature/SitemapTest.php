<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Playlist;
use App\Models\Song;
use App\Support\Seo\Sitemap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<string> */
    private function locs(string $url): array
    {
        $response = $this->get($url)->assertOk();
        $xml = simplexml_load_string($response->getContent());

        $this->assertNotFalse($xml, 'XML معتبر نیست.');

        $locs = [];

        foreach ($xml->children() as $node) {
            $locs[] = (string) $node->loc;
        }

        return $locs;
    }

    private function section(string $section, int $page = 1): array
    {
        return $this->locs(route('sitemap.section', ['section' => $section, 'page' => $page], false));
    }

    public function test_index_is_valid_xml_with_the_static_pages_file(): void
    {
        $response = $this->get(route('sitemap.index'))->assertOk();

        $this->assertStringContainsString('application/xml', $response->headers->get('Content-Type'));
        $this->assertSame('noindex', $response->headers->get('X-Robots-Tag'));
        $this->assertSame('sitemapindex', simplexml_load_string($response->getContent())->getName());
        $response->assertSee(route('sitemap.section', ['section' => 'pages', 'page' => 1]), false);
    }

    public function test_empty_sections_are_not_listed_in_the_index(): void
    {
        $this->get(route('sitemap.index'))
            ->assertDontSee('sitemap-songs-', false)
            ->assertDontSee('sitemap-albums-', false)
            ->assertDontSee('sitemap-playlists-', false);
    }

    public function test_pages_file_lists_the_public_listing_pages(): void
    {
        $locs = $this->section('pages');

        foreach (['home', 'songs.index', 'albums.index', 'artists.index', 'categories.index', 'playlists.index', 'radio'] as $name) {
            $this->assertContains(route($name), $locs);
        }
    }

    public function test_songs_file_has_only_published_songs_with_lastmod(): void
    {
        $live = Song::factory()->create();
        $draft = Song::factory()->draft()->create();
        $scheduled = Song::factory()->create(['published_at' => now()->addDay()]);

        $response = $this->get(route('sitemap.section', ['section' => 'songs', 'page' => 1]))->assertOk();

        $response->assertSee(route('songs.show', $live), false)
            ->assertSee('<lastmod>', false)
            ->assertDontSee(route('songs.show', $draft), false)
            ->assertDontSee(route('songs.show', $scheduled), false);

        $this->get(route('sitemap.index'))->assertSee('sitemap-songs-1.xml', false);
    }

    public function test_albums_file_has_only_published_albums(): void
    {
        $live = Album::factory()->create();
        $draft = Album::factory()->draft()->create();

        $this->get(route('sitemap.section', ['section' => 'albums', 'page' => 1]))
            ->assertSee(route('albums.show', $live), false)
            ->assertDontSee(route('albums.show', $draft), false);
    }

    public function test_artists_need_a_published_song(): void
    {
        $withSong = Artist::factory()->create();
        $withDraftOnly = Artist::factory()->create();
        $without = Artist::factory()->create();

        Song::factory()->create()->artists()->attach($withSong->id, ['position' => 1]);
        Song::factory()->draft()->create()->artists()->attach($withDraftOnly->id, ['position' => 1]);

        $this->get(route('sitemap.section', ['section' => 'artists', 'page' => 1]))
            ->assertSee(route('artists.show', $withSong), false)
            ->assertDontSee(route('artists.show', $withDraftOnly), false)
            ->assertDontSee(route('artists.show', $without), false);
    }

    public function test_categories_are_listed(): void
    {
        $category = Category::factory()->create();

        $this->get(route('sitemap.section', ['section' => 'categories', 'page' => 1]))
            ->assertSee(route('categories.show', $category), false);
    }

    public function test_playlists_must_be_public_and_have_a_published_song(): void
    {
        $song = Song::factory()->create();

        $listed = Playlist::factory()->public()->create();
        $listed->songs()->attach($song->id, ['position' => 1]);

        $empty = Playlist::factory()->public()->create();

        $private = Playlist::factory()->private()->create();
        $private->songs()->attach($song->id, ['position' => 1]);

        $this->get(route('sitemap.section', ['section' => 'playlists', 'page' => 1]))
            ->assertSee(route('playlists.show', $listed), false)
            ->assertDontSee(route('playlists.show', $empty), false)
            ->assertDontSee(route('playlists.show', $private), false);
    }

    public function test_large_sections_are_split_into_several_files(): void
    {
        $this->app->bind(Sitemap::class, fn () => new Sitemap(2));

        Song::factory()->count(3)->create();

        $this->get(route('sitemap.index'))
            ->assertSee('sitemap-songs-1.xml', false)
            ->assertSee('sitemap-songs-2.xml', false)
            ->assertDontSee('sitemap-songs-3.xml', false);

        $this->assertCount(2, $this->section('songs', 1));
        $this->assertCount(1, $this->section('songs', 2));
        $this->get(route('sitemap.section', ['section' => 'songs', 'page' => 3], false))->assertNotFound();
    }

    public function test_unknown_sections_and_out_of_range_pages_are_404(): void
    {
        $this->get('/sitemap-users-1.xml')->assertNotFound();
        $this->get('/sitemap-pages-2.xml')->assertNotFound();
        $this->get('/sitemap-songs-0.xml')->assertNotFound();
        $this->get('/sitemap-songs-9.xml')->assertNotFound();
    }

    public function test_sitemap_entries_never_leak_unpublished_titles_or_ids(): void
    {
        $draft = Song::factory()->draft()->create(['title' => 'پیش‌نویس محرمانه']);

        $body = $this->get(route('sitemap.section', ['section' => 'songs', 'page' => 1]))->getContent();

        $this->assertStringNotContainsString('محرمانه', $body);
        $this->assertStringNotContainsString(rawurlencode((string) $draft->slug), $body);
    }
}
