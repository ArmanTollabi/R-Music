<?php

namespace Tests\Feature;

use App\Models\Song;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SongsIndexTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_index_lists_only_published_songs_newest_first(): void
    {
        $old = Song::factory()->create(['title' => 'قدیمی', 'published_at' => now()->subDays(5)]);
        $new = Song::factory()->create(['title' => 'تازه', 'published_at' => now()->subDay()]);
        Song::factory()->draft()->create(['title' => 'پیش‌نویس مخفی']);
        Song::factory()->create(['title' => 'زمان‌بندی مخفی', 'published_at' => now()->addDay()]);

        $response = $this->get(route('songs.index'))->assertOk()
            ->assertSee(__('site.song.index_title'))
            ->assertDontSee('پیش‌نویس مخفی')
            ->assertDontSee('زمان‌بندی مخفی');

        $this->assertSame([$new->id, $old->id], $response->viewData('songs')->pluck('id')->all());
    }

    public function test_sorting_by_oldest_and_title(): void
    {
        $b = Song::factory()->create(['title' => 'ب', 'published_at' => now()->subDays(1)]);
        $a = Song::factory()->create(['title' => 'الف', 'published_at' => now()->subDays(3)]);
        $c = Song::factory()->create(['title' => 'پ', 'published_at' => now()->subDays(2)]);

        $oldest = $this->get(route('songs.index', ['sort' => 'oldest']))->viewData('songs')->pluck('id')->all();
        $this->assertSame([$a->id, $c->id, $b->id], $oldest);

        $byTitle = $this->get(route('songs.index', ['sort' => 'title']))->viewData('songs')->pluck('id')->all();
        $this->assertSame([$a->id, $b->id, $c->id], $byTitle);
    }

    public function test_unknown_sort_falls_back_to_latest_and_sorted_pages_are_noindex(): void
    {
        Song::factory()->count(2)->create();

        $this->get(route('songs.index', ['sort' => 'hack;drop']))->assertOk()
            ->assertSee('content="index,follow"', false)
            ->assertSee('aria-current="page"', false);

        $this->get(route('songs.index', ['sort' => 'title']))->assertOk()
            ->assertSee('content="noindex,follow"', false);
    }

    public function test_pagination_has_24_per_page_and_keeps_the_sort(): void
    {
        Song::factory()->count(30)->create();

        $first = $this->get(route('songs.index', ['sort' => 'title']))->assertOk();
        $this->assertCount(24, $first->viewData('songs'));
        $first->assertSee('sort=title', false)->assertSee('page=2', false);

        $this->assertCount(6, $this->get(route('songs.index', ['sort' => 'title', 'page' => 2]))->viewData('songs'));
    }

    public function test_empty_state_and_navigation_links(): void
    {
        $this->get(route('songs.index'))->assertOk()->assertSee(__('site.song.index_empty'));

        $html = $this->get(route('home'))->assertOk()->getContent();
        $this->assertStringContainsString('href="'.route('songs.index').'"', $html);
    }

    public function test_header_marks_songs_link_as_current(): void
    {
        Song::factory()->create();

        $html = $this->get(route('songs.index'))->getContent();

        $this->assertMatchesRegularExpression('/<a\s[^>]*href="'.preg_quote(route('songs.index'), '/').'"[^>]*aria-current="page"/s', $html);
    }
}
