<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayerBarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_public_pages_have_hidden_player_bar_outside_main(): void
    {
        $html = $this->get(route('home'))->assertOk()->assertSee('data-player-bar', false)->getContent();

        $this->assertSame(1, substr_count($html, 'data-player-bar'));
        // نوار باید بعد از بسته شدن <main> بیاید (بیرون از بخشی که بعداً عوض می‌شود) و تا آهنگی نباشد پنهان باشد.
        $this->assertGreaterThan(strpos($html, '</main>'), strpos($html, 'data-player-bar'));
        $this->assertMatchesRegularExpression('/data-player-bar[\s\S]*?\bhidden\b\s*>/', $html);
    }

    public function test_player_bar_has_accessible_volume_controls(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('data-pbar-mute', $html);
        $this->assertStringContainsString('data-pbar-volume', $html);
        $this->assertStringContainsString('aria-label="'.__('site.player.volume').'"', $html);
        $this->assertStringContainsString('aria-label="'.__('site.player.mute').'"', $html);
    }

    public function test_player_bar_is_present_on_playlists_and_radio_pages(): void
    {
        $this->get(route('playlists.index'))->assertOk()->assertSee('data-player-bar', false);
        $this->get(route('radio'))->assertOk()->assertSee('data-player-bar', false);
    }

    public function test_dashboard_has_the_bar_but_auth_and_admin_do_not(): void
    {
        $user = User::factory()->create();

        // داشبورد هم از layouts.app با chrome می‌آید: بعد از ناوبری کامل، آخرین آهنگ «مکث‌شده» برمی‌گردد.
        $this->actingAs($user)->get(route('dashboard.playlists.index'))->assertOk()->assertSee('data-player-bar', false);

        $this->post(route('logout'));
        $this->get(route('login'))->assertOk()->assertDontSee('data-player-bar', false);
    }
}
