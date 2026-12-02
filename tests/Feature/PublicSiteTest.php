<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Setting;
use App\Models\Song;
use App\Models\SongFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
    }

    private function song(array $attributes = [], bool $withFile = true, ?Category $category = null, ?Artist $artist = null): Song
    {
        $song = Song::factory()->create($attributes);

        if ($withFile) {
            Storage::disk('public')->put('songs/'.$song->id.'.mp3', 'x');
            SongFile::create(['song_id' => $song->id, 'quality' => 128, 'path' => 'songs/'.$song->id.'.mp3', 'size_bytes' => 1048576]);
        }
        if ($category) {
            $song->categories()->attach($category);
        }
        if ($artist) {
            $song->artists()->attach($artist);
        }

        return $song;
    }

    // ---------- صفحه‌ی اصلی ----------

    public function test_home_suggestions_follow_setting_and_only_published(): void
    {
        Setting::set(Setting::DAILY_SUGGESTIONS_COUNT, 3);
        Song::factory()->count(6)->create();
        $draft = Song::factory()->draft()->create(['title' => 'پیش‌نویس مخفی']);
        $future = Song::factory()->create(['title' => 'زمان‌بندی مخفی', 'published_at' => now()->addDay()]);

        $response = $this->get('/')->assertOk();

        $this->assertCount(3, $response->viewData('suggestions'));
        $response->assertDontSee('پیش‌نویس مخفی')->assertDontSee('زمان‌بندی مخفی');
    }

    public function test_home_shows_at_most_five_most_recent_categories_with_six_songs(): void
    {
        $categories = collect(range(1, 6))->map(fn ($i) => Category::factory()->create(['name' => 'گروه'.$i]));

        foreach ($categories as $i => $category) {
            // دسته‌ی ۶ قدیمی‌ترین آخرین آهنگ را دارد
            $this->song(['published_at' => now()->subDays(10 - $i)], true, $category);
        }
        foreach (range(1, 8) as $n) {
            $this->song(['published_at' => now()->subHours($n)], true, $categories[5]);
        }

        $sections = $this->get('/')->assertOk()->viewData('sections');

        $this->assertCount(5, $sections);
        foreach ($sections as $section) {
            $this->assertLessThanOrEqual(6, $section->latestSongs->count());
        }
        $this->assertSame($categories[5]->id, $sections->first()->id);
    }

    public function test_empty_categories_are_hidden_on_home(): void
    {
        $empty = Category::factory()->create(['name' => 'دسته‌ی خالی']);
        $draftOnly = Category::factory()->create(['name' => 'فقط پیش‌نویس']);
        Song::factory()->draft()->create()->categories()->attach($draftOnly);
        $full = Category::factory()->create(['name' => 'دسته‌ی پر']);
        $this->song([], true, $full);

        // هدر همه‌ی دسته‌ها را فهرست می‌کند؛ فقط بخش‌های صفحه‌ی اصلی دسته‌ی خالی را نشان نمی‌دهند.
        $sections = $this->get('/')->assertOk()->viewData('sections');

        $this->assertSame([$full->id], $sections->pluck('id')->all());
        $this->assertNotContains($empty->id, $sections->pluck('id')->all());
        $this->assertNotContains($draftOnly->id, $sections->pluck('id')->all());
    }

    public function test_home_has_single_h1(): void
    {
        $this->assertSame(1, substr_count($this->get('/')->getContent(), '<h1'));
    }

    // ---------- هدر ----------

    public function test_header_shows_eight_categories_and_show_all(): void
    {
        foreach (range(1, 9) as $i) {
            Category::factory()->create(['name' => sprintf('دسته-%02d', $i)]);
        }

        $this->get('/')->assertSee('دسته-08')->assertDontSee('دسته-09')->assertSee(__('site.nav.all_categories'));
    }

    public function test_header_always_has_show_all_even_when_eight_or_fewer(): void
    {
        foreach (range(1, 8) as $i) {
            Category::factory()->create();
            Artist::factory()->create();
        }

        $this->get('/')->assertSee(__('site.nav.all_categories'))->assertSee(__('site.nav.all_artists'));
    }

    public function test_header_lists_artists_and_show_all(): void
    {
        foreach (range(1, 9) as $i) {
            Artist::factory()->create(['name' => sprintf('هنرمند-%02d', $i)]);
        }

        $this->get('/')->assertSee('هنرمند-08')->assertDontSee('هنرمند-09')->assertSee(__('site.nav.all_artists'));
    }

    public function test_header_nests_subcategories_and_links_radio_and_search(): void
    {
        $parent = Category::factory()->create(['name' => 'والد']);
        Category::factory()->create(['name' => 'فرزند', 'parent_id' => $parent->id]);

        $this->get('/')
            ->assertSee('فرزند')
            ->assertSee('data-subgroup-button', false)
            ->assertSee(route('radio'), false)
            ->assertSee('data-search', false)
            ->assertSee('data-min="2"', false);
    }

    public function test_user_menu_order_is_admin_then_dashboard_then_likes_for_staff(): void
    {
        $this->actingAs($this->userWith(Role::Author))->get('/')
            ->assertSeeInOrder([route('admin.home'), route('dashboard.profile'), route('dashboard.likes'), route('logout')], false);
    }

    public function test_regular_user_menu_has_no_admin_link(): void
    {
        $this->actingAs($this->userWith(Role::User))->get('/')
            ->assertDontSee(route('admin.home'), false)
            ->assertSeeInOrder([route('dashboard.profile'), route('dashboard.likes')], false);
    }

    public function test_account_controls_live_outside_the_mobile_panel(): void
    {
        $html = $this->get('/')->getContent();

        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_use_internal_errors($previous);
        $xpath = new \DOMXPath($dom);

        // دکمه‌های حساب داخل پنل همبرگری نیستند (همیشه در نوار هدر دیده می‌شوند).
        $this->assertSame(0, $xpath->query("//*[@data-nav-panel]//*[contains(@class,'site-header__actions')]")->length);
        $this->assertSame(1, $xpath->query("//header//*[contains(@class,'site-header__actions')]")->length);
        // موبایل یک دکمه‌ی ترکیبی دارد.
        $this->assertSame(1, $xpath->query("//*[contains(@class,'auth-combined')]")->length);
        $this->assertStringContainsString(__('site.nav.login_register'), $html);
    }

    public function test_user_menu_is_outside_the_mobile_panel_when_logged_in(): void
    {
        $html = $this->actingAs($this->userWith(Role::Author))->get('/')->getContent();

        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_use_internal_errors($previous);
        $xpath = new \DOMXPath($dom);

        $this->assertSame(0, $xpath->query("//*[@data-nav-panel]//*[contains(@class,'nav-dropdown--user')]")->length);
        $this->assertSame(1, $xpath->query("//header//*[contains(@class,'nav-dropdown--user')]")->length);
    }

    public function test_header_shows_login_to_guests_and_logout_to_users(): void
    {
        $this->get('/')->assertSee(route('login'), false)->assertDontSee(route('logout'), false);
        $this->actingAs(User::factory()->create())->get('/')->assertSee(route('logout'), false);
    }

    // ---------- خواننده ----------

    public function test_artist_page_shows_dates_bio_and_max_six_latest_songs(): void
    {
        $artist = Artist::factory()->deceased()->create(['bio' => 'زندگی‌نامه‌ی آزمایشی']);
        foreach (range(1, 8) as $n) {
            $this->song(['published_at' => now()->subDays($n)], true, null, $artist);
        }
        $this->song(['title' => 'پیش‌نویس این خواننده', 'published_at' => null], false, null, $artist);

        $response = $this->get(route('artists.show', $artist))->assertOk();

        $response->assertSee('زندگی‌نامه‌ی آزمایشی')
            ->assertSee(__('site.artist.born'))
            ->assertSee(__('site.artist.died'))
            ->assertSee(__('site.artist.works'))
            ->assertDontSee('پیش‌نویس این خواننده');
        $this->assertCount(6, $response->viewData('works'));
    }

    public function test_living_artist_has_no_death_date_row(): void
    {
        $artist = Artist::factory()->create(['death_date' => null]);

        $this->get(route('artists.show', $artist))->assertOk()->assertDontSee(__('site.artist.died'));
    }

    public function test_artists_index_lists_artists(): void
    {
        $artist = Artist::factory()->create(['name' => 'نام یکتا']);

        $this->get(route('artists.index'))->assertOk()->assertSee('نام یکتا')->assertSee(route('artists.show', $artist), false);
    }

    // ---------- دسته‌بندی ----------

    public function test_category_page_includes_child_songs_and_hides_unpublished(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $parent->id]);
        $this->song(['title' => 'آهنگ زیردسته'], true, $child);
        $this->song(['title' => 'آهنگ پیش‌نویس', 'published_at' => null], false, $parent);

        $this->get(route('categories.show', $parent))->assertOk()->assertSee('آهنگ زیردسته')->assertDontSee('آهنگ پیش‌نویس');
        $this->get(route('categories.index'))->assertOk()->assertSee($parent->name);
    }

    public function test_categories_index_counts_songs_including_children_without_duplicates(): void
    {
        $parent = Category::factory()->create(['name' => 'والد شمارنده']);
        $child = Category::factory()->create(['name' => 'فرزند شمارنده', 'parent_id' => $parent->id]);
        $both = $this->song([], true, $parent);
        $both->categories()->attach($child);
        $this->song([], true, $child);
        $this->song(['published_at' => null], false, $child);

        $categories = $this->get(route('categories.index'))->assertOk()
            ->assertSee(__('site.category.subcategories'))->viewData('categories');

        $this->assertSame(2, $categories->first()->songs_count);
        $this->assertSame(2, $categories->first()->children->first()->songs_count);
    }

    // ---------- آهنگ ----------

    public function test_song_page_visible_when_published(): void
    {
        $song = $this->song(['title' => 'آهنگ منتشرشده']);

        $this->get(route('songs.show', $song))->assertOk()->assertSee('آهنگ منتشرشده')->assertSee(__('site.song.instrumental'));
    }

    public function test_song_page_shows_publish_date_and_time_in_tehran(): void
    {
        // ۱۰:۳۰ UTC = ۱۴:۰۰ به وقت تهران
        $song = $this->song(['published_at' => \Carbon\Carbon::parse('2026-01-01 10:30:00', 'UTC')]);

        $this->get(route('songs.show', $song))->assertOk()
            ->assertSee('۱۴:۰۰')
            ->assertSee(__('site.song.at_time', ['time' => '۱۴:۰۰']));
    }

    public function test_draft_and_scheduled_songs_are_404(): void
    {
        $draft = Song::factory()->draft()->create();
        $scheduled = Song::factory()->create(['published_at' => now()->addDay()]);

        $this->get(route('songs.show', $draft))->assertNotFound();
        $this->get(route('songs.show', $scheduled))->assertNotFound();
    }

    public function test_guest_can_download_published_song(): void
    {
        $song = $this->song();

        $this->get(route('songs.download', [$song, 128]))->assertOk()->assertDownload();
    }

    public function test_download_unknown_quality_or_missing_file_or_draft_is_404(): void
    {
        $song = $this->song();
        $draft = $this->song(['published_at' => null]);

        $this->get('/songs/'.$song->slug.'/download/64')->assertNotFound();
        $this->get(route('songs.download', [$song, 320]))->assertNotFound();
        $this->get(route('songs.download', [$draft, 128]))->assertNotFound();
    }

    // ---------- جستجو ----------

    public function test_search_ignores_terms_under_two_chars(): void
    {
        $this->song(['title' => 'الف']);

        $this->getJson(route('search', ['q' => 'ا']))->assertOk()->assertExactJson(['results' => [], 'total' => 0, 'all_url' => null]);
        $this->getJson(route('search'))->assertOk()->assertExactJson(['results' => [], 'total' => 0, 'all_url' => null]);
    }

    public function test_search_matches_title_lyrics_and_artist_name(): void
    {
        $artist = Artist::factory()->create(['name' => 'خواننده‌ی تست']);
        $this->song(['title' => 'عنوان‌یاب', 'lyrics' => 'x'], true);
        $this->song(['title' => 'a1', 'lyrics' => 'متن‌یاب در شعر'], true);
        $this->song(['title' => 'a2', 'lyrics' => 'x'], true, null, $artist);

        $this->getJson(route('search', ['q' => 'عنوان‌یاب']))->assertJsonCount(1, 'results');
        $this->getJson(route('search', ['q' => 'متن‌یاب']))->assertJsonCount(1, 'results');
        $this->getJson(route('search', ['q' => 'خواننده‌ی تست']))->assertJsonCount(1, 'results');
    }

    public function test_search_excludes_drafts_and_limits_to_seven_and_escapes_wildcards(): void
    {
        Song::factory()->count(10)->create(['title' => 'مشترک زیاد']);
        Song::factory()->draft()->create(['title' => 'مشترک پنهان']);
        Song::factory()->create(['title' => 'عادی']);

        $this->getJson(route('search', ['q' => 'مشترک']))->assertJsonCount(7, 'results')->assertJsonPath('total', 10);
        $this->getJson(route('search', ['q' => 'پنهان']))->assertJsonCount(0, 'results');
        $this->getJson(route('search', ['q' => '%%']))->assertJsonCount(0, 'results');
    }

    public function test_search_result_shape(): void
    {
        $artist = Artist::factory()->create(['name' => 'فلانی']);
        $song = $this->song(['title' => 'شکل نتیجه'], true, null, $artist);

        $this->getJson(route('search', ['q' => 'شکل']))->assertJson(['results' => [[
            'title' => 'شکل نتیجه',
            'artists' => 'فلانی',
            'url' => route('songs.show', $song),
        ]]]);
    }

    public function test_view_all_link_only_when_more_than_three_results(): void
    {
        Song::factory()->count(3)->create(['title' => 'نتیجه سه']);
        $this->getJson(route('search', ['q' => 'نتیجه سه']))->assertJsonPath('total', 3)->assertJsonPath('all_url', null);

        Song::factory()->create(['title' => 'نتیجه سه چهارم']);
        $this->getJson(route('search', ['q' => 'نتیجه سه']))
            ->assertJsonPath('total', 4)
            ->assertJsonPath('all_url', route('search.results', ['q' => 'نتیجه سه']));
    }

    public function test_search_results_page_shows_all_matches_paginated_and_hides_drafts(): void
    {
        Song::factory()->count(30)->create(['title' => 'پیدا شدنی']);
        Song::factory()->draft()->create(['title' => 'پیدا شدنی پنهان']);

        $response = $this->get(route('search.results', ['q' => 'پیدا شدنی']))->assertOk();

        $this->assertSame(30, $response->viewData('songs')->total());
        $this->assertCount(24, $response->viewData('songs')->items());
        $response->assertDontSee('پیدا شدنی پنهان');
        $this->get(route('search.results', ['q' => 'پیدا شدنی', 'page' => 2]))->assertOk();
    }

    public function test_search_results_page_requires_two_chars(): void
    {
        $this->get(route('search.results', ['q' => 'ا']))->assertOk()->assertSee(__('site.search.too_short', ['min' => '۲']));
        $this->get(route('search.results'))->assertOk();
    }

    public function test_header_search_form_submits_to_results_page(): void
    {
        $this->get('/')->assertSee('action="'.route('search.results').'"', false)->assertSee('name="q"', false);
    }

    // ---------- رادیو و پخش ----------

    public function test_stream_supports_range_requests_for_seeking(): void
    {
        $song = $this->song();
        Storage::disk('public')->put('songs/'.$song->id.'.mp3', str_repeat('a', 1000));

        $this->get(route('songs.stream', [$song, 128]))->assertOk()->assertHeader('Accept-Ranges', 'bytes');

        $this->get(route('songs.stream', [$song, 128]), ['Range' => 'bytes=100-199'])
            ->assertStatus(206)
            ->assertHeader('Content-Range', 'bytes 100-199/1000');
    }

    public function test_stream_is_404_for_drafts_missing_quality_and_bad_quality(): void
    {
        $song = $this->song();
        $draft = $this->song(['published_at' => null]);

        $this->get(route('songs.stream', [$song, 320]))->assertNotFound();
        $this->get(route('songs.stream', [$draft, 128]))->assertNotFound();
        $this->get('/songs/'.$song->slug.'/stream/64')->assertNotFound();
    }


    public function test_radio_page_renders(): void
    {
        $this->get(route('radio'))->assertOk()->assertSee('data-radio', false);
    }

    public function test_radio_next_returns_playable_song_with_artists_and_prefers_320(): void
    {
        $artist = Artist::factory()->create(['name' => 'خواننده رادیو']);
        $song = $this->song(['title' => 'پخش رادیو'], true, null, $artist);
        Storage::disk('public')->put('songs/hq.mp3', 'x');
        SongFile::create(['song_id' => $song->id, 'quality' => 320, 'path' => 'songs/hq.mp3', 'size_bytes' => 10]);

        $this->getJson(route('radio.next'))
            ->assertOk()
            ->assertJsonPath('id', $song->id)
            ->assertJsonPath('artists', ['خواننده رادیو'])
            ->assertJsonPath('src', route('songs.stream', [$song, 320]));
    }

    public function test_radio_falls_back_to_128_when_there_is_no_320(): void
    {
        $song = $this->song(['title' => 'فقط ۱۲۸']);

        $this->getJson(route('radio.next'))
            ->assertOk()
            ->assertJsonPath('src', route('songs.stream', [$song, 128]));
    }

    public function test_radio_next_has_empty_artists_for_instrumental(): void
    {
        $this->song();

        $this->getJson(route('radio.next'))->assertOk()->assertJsonPath('artists', []);
    }

    public function test_radio_next_excludes_current_song_when_possible(): void
    {
        $a = $this->song();
        $b = $this->song();

        foreach (range(1, 8) as $_) {
            $this->getJson(route('radio.next', ['exclude' => $a->id]))->assertJsonPath('id', $b->id);
        }
    }

    public function test_radio_next_repeats_the_only_song_instead_of_failing(): void
    {
        $only = $this->song();

        $this->getJson(route('radio.next', ['exclude' => $only->id]))->assertOk()->assertJsonPath('id', $only->id);
    }

    public function test_radio_skips_drafts_and_songs_without_files(): void
    {
        $this->song(['published_at' => null]);
        $this->song([], false);

        $this->getJson(route('radio.next'))->assertNotFound()->assertJsonPath('message', __('site.radio.empty'));
    }

    // ---------- تنظیمات ----------

    private function userWith(Role $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role->value])->save();

        return $user;
    }

    public function test_creator_can_update_suggestion_count(): void
    {
        $this->actingAs($this->userWith(Role::Creator))
            ->put(route('admin.settings.update'), ['daily_suggestions_count' => 9])
            ->assertRedirect();

        $this->assertSame('9', (string) Setting::get(Setting::DAILY_SUGGESTIONS_COUNT));
    }

    public function test_suggestion_count_is_validated(): void
    {
        $creator = $this->userWith(Role::Creator);

        foreach (['0', '31', 'abc', ''] as $bad) {
            $this->actingAs($creator)
                ->put(route('admin.settings.update'), ['daily_suggestions_count' => $bad])
                ->assertSessionHasErrors('daily_suggestions_count');
        }
    }

    public function test_author_and_user_cannot_access_settings(): void
    {
        $this->get(route('admin.settings.edit'))->assertRedirect(route('login'));

        $this->actingAs($this->userWith(Role::Author))->get(route('admin.settings.edit'))->assertForbidden();
        $this->actingAs($this->userWith(Role::Author))->put(route('admin.settings.update'), ['daily_suggestions_count' => 5])->assertForbidden();
        $this->actingAs($this->userWith(Role::User))->get(route('admin.settings.edit'))->assertForbidden();
    }

    public function test_pagination_uses_the_shared_button_style(): void
    {
        for ($i = 0; $i < 25; $i++) {
            $this->song(['title' => 'آهنگ آزمایشی '.$i]);
        }

        $this->get(route('search.results', ['q' => 'آهنگ آزمایشی']))
            ->assertOk()
            ->assertSee('class="pagination"', false)
            ->assertSee('pagination__item is-current', false)
            ->assertSee(__('site.pagination.next'))
            ->assertDontSee('Showing', false);
    }

    public function test_view_all_button_appears_only_when_artist_has_more_than_six_songs(): void
    {
        $few = Artist::factory()->create();
        foreach (range(1, 6) as $n) {
            $this->song([], true, null, $few);
        }
        $this->get(route('artists.show', $few))->assertOk()->assertDontSee(route('artists.songs', $few), false);

        $many = Artist::factory()->create();
        foreach (range(1, 7) as $n) {
            $this->song([], true, null, $many);
        }
        $this->get(route('artists.show', $many))->assertOk()
            ->assertSee('class="section__all"', false)
            ->assertSee(route('artists.songs', $many), false)
            ->assertSee(__('site.artist.view_all_songs'));
    }

    public function test_artist_all_songs_page_lists_everything_published_with_pagination(): void
    {
        $artist = Artist::factory()->create();
        foreach (range(1, 26) as $n) {
            $this->song(['title' => 'اثر شماره '.$n, 'published_at' => now()->subMinutes($n)], true, null, $artist);
        }
        $this->song(['title' => 'اثر پیش‌نویس', 'published_at' => null], false, null, $artist);
        $this->song(['title' => 'اثر خواننده‌ی دیگر']);

        $this->get(route('artists.songs', $artist))->assertOk()
            ->assertSee(__('site.artist.all_songs_title', ['name' => $artist->name]))
            ->assertSee('اثر شماره 1')
            ->assertSee('class="pagination"', false)
            ->assertSee('page-head__back', false)
            ->assertSee(route('artists.show', $artist), false)
            ->assertDontSee('اثر پیش‌نویس')
            ->assertDontSee('اثر خواننده‌ی دیگر');

        $this->get(route('artists.songs', $artist).'?page=2')->assertOk()->assertSee('اثر شماره 26');
    }
}
