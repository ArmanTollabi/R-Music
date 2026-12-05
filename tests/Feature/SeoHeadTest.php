<?php

namespace Tests\Feature;

use App\Models\Song;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoHeadTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_has_social_cards_and_default_image(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
            ->assertSee('<meta property="og:image" content="'.asset('images/og-default.png').'">', false)
            ->assertSee('<meta name="twitter:image" content="'.asset('images/og-default.png').'">', false)
            ->assertSee('<meta name="theme-color" content="#0a0a0a">', false);
    }

    public function test_default_image_file_exists(): void
    {
        $this->assertFileExists(public_path('images/og-default.png'));
    }

    public function test_page_image_is_made_absolute_and_uses_the_small_card(): void
    {
        $html = $this->blade('<x-layouts.app title="t" og-image="/storage/covers/a.jpg" :chrome="false"></x-layouts.app>');

        $html->assertSee('<meta property="og:image" content="'.url('/storage/covers/a.jpg').'">', false)
            ->assertSee('<meta name="twitter:card" content="summary">', false);
    }

    public function test_absolute_image_url_is_kept_as_is(): void
    {
        $this->blade('<x-layouts.app title="t" og-image="https://cdn.example.com/a.jpg" :chrome="false"></x-layouts.app>')
            ->assertSee('<meta property="og:image" content="https://cdn.example.com/a.jpg">', false);
    }

    public function test_first_page_has_plain_canonical_and_title(): void
    {
        $this->get(route('artists.index'))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('artists.index').'">', false)
            ->assertDontSee(__('seo.page', ['number' => '۲']));
    }

    public function test_later_pages_have_self_canonical_and_their_own_title(): void
    {
        $this->get(route('artists.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('artists.index').'?page=2">', false)
            ->assertSee(__('seo.page', ['number' => '۲']));
    }

    public function test_junk_page_values_are_treated_as_first_page(): void
    {
        foreach (['abc', '-3', '0', '2<script>', '1.5'] as $junk) {
            $this->get(route('artists.index', ['page' => $junk]))
                ->assertSee('<link rel="canonical" href="'.route('artists.index').'">', false);
        }
    }

    public function test_extra_query_parameters_never_reach_the_canonical(): void
    {
        $this->get(route('artists.index', ['page' => 2, 'utm_source' => 'x']))
            ->assertSee('<link rel="canonical" href="'.route('artists.index').'?page=2">', false);
    }

    public function test_description_is_stripped_collapsed_and_limited(): void
    {
        $long = "<b>خط اول</b>\n\n   خط دوم ".str_repeat('کلمه ', 80);

        $html = $this->blade('<x-layouts.app title="t" :description="$d" :chrome="false"></x-layouts.app>', ['d' => $long]);

        $html->assertSee('خط اول خط دوم', false)->assertDontSee('<b>خط اول', false);

        preg_match('/<meta name="description" content="([^"]*)"/u', (string) $html, $m);
        $this->assertLessThanOrEqual(163, mb_strlen(html_entity_decode($m[1])));
    }

    public function test_json_ld_blocks_are_printed_and_cannot_close_the_script_tag(): void
    {
        $schema = [['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => '</script><b>x</b> & "q"']];

        $html = $this->blade('<x-layouts.app title="t" :schema="$s" :chrome="false"></x-layouts.app>', ['s' => $schema]);

        $html->assertSee('<script type="application/ld+json">', false)
            ->assertSee('"@type":"WebSite"', false)
            ->assertDontSee('</script><b>x</b>', false);

        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', (string) $html, $m);
        $this->assertSame($schema[0], json_decode($m[1], true));
    }

    public function test_pages_without_schema_print_no_json_ld(): void
    {
        $this->blade('<x-layouts.app title="t" :chrome="false"></x-layouts.app>')->assertDontSee('application/ld+json', false);
    }

    public function test_song_page_uses_its_own_title_and_the_default_image_without_cover(): void
    {
        $song = Song::factory()->create(['cover_path' => null]);

        $this->get(route('songs.show', $song))
            ->assertOk()
            ->assertSee('<meta property="og:type" content="music.song">', false)
            ->assertSee('<meta property="og:image" content="'.asset('images/og-default.png').'">', false);
    }
}
