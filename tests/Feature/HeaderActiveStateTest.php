<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeaderActiveStateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /** آیا لینکی با این href، این مقدار aria-current را دارد؟ */
    private function linkIsCurrent(string $html, string $url, string $value): bool
    {
        return (bool) preg_match('/<a\s[^>]*href="'.preg_quote($url, '/').'"[^>]*aria-current="'.$value.'"/s', $html);
    }

    private function buttonIsCurrent(string $html, string $label): bool
    {
        return (bool) preg_match('/<button[^>]*aria-current="true"[^>]*data-dropdown-button[^>]*>\s*'.preg_quote($label, '/').'/s', $html);
    }

    public function test_home_link_is_active_on_the_home_page(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertTrue($this->linkIsCurrent($html, route('home'), 'page'));
        $this->assertFalse($this->buttonIsCurrent($html, __('site.nav.categories')));
    }

    public function test_view_all_links_are_always_in_the_dropdowns(): void
    {
        Category::factory()->create();
        Artist::factory()->create();

        $this->get(route('home'))->assertOk()
            ->assertSee('href="'.route('categories.index').'" class="nav-dropdown__all"', false)
            ->assertSee('href="'.route('artists.index').'" class="nav-dropdown__all"', false);
    }

    public function test_category_page_marks_the_section_and_the_category(): void
    {
        $category = Category::factory()->create();
        $other = Category::factory()->create();

        $html = $this->get(route('categories.show', $category))->assertOk()->getContent();

        $this->assertTrue($this->buttonIsCurrent($html, __('site.nav.categories')));
        $this->assertTrue($this->linkIsCurrent($html, route('categories.show', $category), 'page'));
        $this->assertFalse($this->linkIsCurrent($html, route('categories.show', $other), 'page'));
        $this->assertFalse($this->buttonIsCurrent($html, __('site.nav.artists')));
    }

    public function test_subcategory_page_marks_parent_and_child(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $parent->id]);

        $html = $this->get(route('categories.show', $child))->assertOk()->getContent();

        $this->assertTrue($this->buttonIsCurrent($html, __('site.nav.categories')));
        $this->assertTrue($this->linkIsCurrent($html, route('categories.show', $parent), 'true'));
        $this->assertTrue($this->linkIsCurrent($html, route('categories.show', $child), 'page'));
        // زیرمنوی والد باز است تا زیردسته‌ی فعال دیده شود.
        $this->assertMatchesRegularExpression('/data-subgroup-menu\s*>/', $html);
    }

    public function test_categories_index_marks_section_and_view_all(): void
    {
        Category::factory()->create();

        $html = $this->get(route('categories.index'))->assertOk()->getContent();

        $this->assertTrue($this->buttonIsCurrent($html, __('site.nav.categories')));
        $this->assertTrue($this->linkIsCurrent($html, route('categories.index'), 'page'));
    }

    public function test_artists_index_and_artist_page_are_marked(): void
    {
        $artist = Artist::factory()->create();

        $index = $this->get(route('artists.index'))->assertOk()->getContent();
        $this->assertTrue($this->buttonIsCurrent($index, __('site.nav.artists')));
        $this->assertTrue($this->linkIsCurrent($index, route('artists.index'), 'page'));

        $show = $this->get(route('artists.show', $artist))->assertOk()->getContent();
        $this->assertTrue($this->buttonIsCurrent($show, __('site.nav.artists')));
        $this->assertTrue($this->linkIsCurrent($show, route('artists.show', $artist), 'page'));
    }

    public function test_active_artist_and_category_show_up_even_beyond_the_menu_limit(): void
    {
        foreach (range(1, 10) as $i) {
            Artist::factory()->create(['name' => 'الف'.$i]);
            Category::factory()->create(['name' => 'الف'.$i]);
        }

        $lastArtist = Artist::factory()->create(['name' => 'یی آخر']);
        $lastCategory = Category::factory()->create(['name' => 'یی آخر']);

        $artistHtml = $this->get(route('artists.show', $lastArtist))->assertOk()->getContent();
        $categoryHtml = $this->get(route('categories.show', $lastCategory))->assertOk()->getContent();

        $this->assertTrue($this->linkIsCurrent($artistHtml, route('artists.show', $lastArtist), 'page'));
        $this->assertTrue($this->linkIsCurrent($categoryHtml, route('categories.show', $lastCategory), 'page'));
    }
}
