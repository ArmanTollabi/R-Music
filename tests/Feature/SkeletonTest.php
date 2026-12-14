<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SkeletonTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_carry_both_skeleton_templates(): void
    {
        foreach ([route('home'), route('songs.index'), route('albums.index')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('<template id="skeleton-grid">', false)
                ->assertSee('<template id="skeleton-panel">', false)
                ->assertSee(__('ui.loading'));
        }
    }

    public function test_skeleton_announces_loading_to_screen_readers_and_hides_the_shapes(): void
    {
        $html = $this->get(route('home'))->getContent();

        $this->assertStringContainsString('role="status"', $html);
        $this->assertStringContainsString('<span class="sr-only">'.__('ui.loading').'</span>', $html);
        // شکل‌ها (شبکه‌ی کارت‌ها و کارت‌ها) از دید صفحه‌خوان پنهان‌اند.
        $this->assertStringContainsString('<ul class="grid-list grid-list--songs" role="list" aria-hidden="true">', $html);
        $this->assertStringContainsString('<article class="song-card" aria-hidden="true">', $html);
    }

    public function test_pages_without_site_chrome_have_no_skeleton(): void
    {
        $this->blade('<x-layouts.app title="t" :chrome="false"></x-layouts.app>')
            ->assertDontSee('skeleton-grid', false);
    }
}
