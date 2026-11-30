<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayerBarScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_player_bar_is_on_public_and_dashboard_pages(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('data-player-bar', false);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard.likes'))->assertOk()->assertSee('data-player-bar', false);
    }

    public function test_player_bar_is_not_on_auth_pages(): void
    {
        $this->get(route('login'))->assertOk()->assertDontSee('data-player-bar', false);
        $this->get(route('register'))->assertOk()->assertDontSee('data-player-bar', false);
    }
}
