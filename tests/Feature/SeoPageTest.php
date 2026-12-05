<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_detail_page_shows_breadcrumbs_ending_with_the_current_page(): void
    {
        $song = Song::factory()->create(['title' => 'آهنگ مسیر']);
        $album = Album::factory()->create(['title' => 'آلبوم مسیر']);
        $artist = Artist::factory()->create(['name' => 'خواننده‌ی مسیر']);
        $playlist = Playlist::factory()->public()->create(['title' => 'پلی‌لیست مسیر']);
        $category = Category::factory()->create(['name' => 'دسته‌ی مسیر']);

        $pages = [
            [route('songs.show', $song), 'آهنگ مسیر', route('songs.index')],
            [route('albums.show', $album), 'آلبوم مسیر', route('albums.index')],
            [route('artists.show', $artist), 'خواننده‌ی مسیر', route('artists.index')],
            [route('playlists.show', $playlist), 'پلی‌لیست مسیر', route('playlists.index')],
            [route('categories.show', $category), 'دسته‌ی مسیر', route('categories.index')],
        ];

        foreach ($pages as [$url, $title, $sectionUrl]) {
            $this->get($url)
                ->assertOk()
                ->assertSee('class="breadcrumbs"', false)
                ->assertSee('aria-label="'.__('seo.breadcrumbs').'"', false)
                ->assertSee('href="'.route('home').'" class="breadcrumbs__link"', false)
                ->assertSee('href="'.$sectionUrl.'" class="breadcrumbs__link"', false)
                ->assertSee('<span class="breadcrumbs__current" aria-current="page">'.$title.'</span>', false);
        }
    }

    public function test_sub_category_breadcrumbs_link_to_the_parent(): void
    {
        $parent = Category::factory()->create(['name' => 'والد مسیر']);
        $child = Category::factory()->create(['name' => 'فرزند مسیر', 'parent_id' => $parent->id]);

        $this->get(route('categories.show', $child))
            ->assertOk()
            ->assertSee('href="'.route('categories.show', $parent).'" class="breadcrumbs__link"', false)
            ->assertSee('aria-current="page">فرزند مسیر</span>', false);
    }

    public function test_index_pages_have_no_breadcrumbs(): void
    {
        $this->get(route('songs.index'))->assertOk()->assertDontSee('class="breadcrumbs"', false);
    }

    public function test_head_links_icons_and_manifest(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<link rel="icon" href="'.asset('favicon.svg').'" type="image/svg+xml">', false)
            ->assertSee('<link rel="apple-touch-icon" href="'.asset('apple-touch-icon.png').'">', false)
            ->assertSee('<link rel="manifest" href="'.asset('site.webmanifest').'">', false);
    }

    public function test_icon_files_and_manifest_are_valid(): void
    {
        foreach (['favicon.svg', 'apple-touch-icon.png', 'icon-192.png', 'icon-512.png', 'site.webmanifest'] as $file) {
            $this->assertFileExists(public_path($file));
        }

        $manifest = json_decode((string) file_get_contents(public_path('site.webmanifest')), true);

        $this->assertIsArray($manifest);
        $this->assertSame('fa', $manifest['lang']);
        $this->assertSame('rtl', $manifest['dir']);
        $this->assertSame('/', $manifest['start_url']);

        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
            [$width, $height] = getimagesize(public_path(ltrim($icon['src'], '/')));
            $this->assertSame($icon['sizes'], $width.'x'.$height);
        }
    }

    public function test_public_playlist_is_indexable_and_private_one_is_not(): void
    {
        $owner = User::factory()->create();
        $public = Playlist::factory()->public()->create(['user_id' => $owner->id]);
        $private = Playlist::factory()->private()->create(['user_id' => $owner->id]);

        $this->get(route('playlists.show', $public))->assertSee('<meta name="robots" content="index,follow">', false);

        $this->actingAs($owner)->get(route('playlists.show', $private))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex,nofollow">', false);
    }

    public function test_song_description_prefers_the_admin_meta_description(): void
    {
        $song = Song::factory()->create(['meta_description' => 'توضیح دستی مدیر برای موتور جستجو', 'lyrics' => 'متن ترانه']);

        $this->get(route('songs.show', $song))
            ->assertSee('<meta name="description" content="توضیح دستی مدیر برای موتور جستجو">', false);
    }

    public function test_song_without_meta_description_falls_back_to_the_lyrics(): void
    {
        $song = Song::factory()->create(['meta_description' => null, 'lyrics' => 'متن ترانه‌ی نمونه']);

        $this->get(route('songs.show', $song))
            ->assertSee('<meta name="description" content="متن ترانه‌ی نمونه">', false);
    }

    public function test_search_results_are_never_indexed(): void
    {
        $this->get(route('search.results', ['q' => 'آهنگ']))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex,follow">', false);
    }
}
