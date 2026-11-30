<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PjaxMarkerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_public_pages_are_marked_as_pjax_enabled(): void
    {
        foreach ([route('home'), route('playlists.index'), route('radio'), route('albums.index')] as $url) {
            $this->get($url)->assertOk()->assertSee('<meta name="site-pjax" content="1">', false);
        }
    }

    public function test_dashboard_and_auth_pages_are_not_pjax(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard.playlists.index'))
            ->assertOk()->assertSee('<meta name="site-pjax" content="0">', false);

        $this->post(route('logout'));
        $this->get(route('login'))->assertOk()->assertSee('<meta name="site-pjax" content="0">', false);
    }

    public function test_main_and_player_bar_are_siblings_so_only_main_is_swapped(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<main id="main"'));
        $this->assertGreaterThan(strpos($html, '</main>'), strpos($html, 'data-player-bar'));
        $this->assertSame(1, substr_count($html, 'id="confirm-modal"'));
    }
}
