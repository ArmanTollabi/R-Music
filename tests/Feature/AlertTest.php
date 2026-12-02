<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlertTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_success_message_is_shown_and_auto_hides(): void
    {
        $this->withSession(['success' => 'ذخیره شد.'])
            ->get('/')
            ->assertOk()
            ->assertSee('ذخیره شد.')
            ->assertSee('data-toast', false)
            ->assertSee('data-toast-autohide', false)
            ->assertSee('role="status"', false);
    }

    public function test_error_message_stays_until_closed(): void
    {
        $this->withSession(['error' => 'مشکلی پیش آمد.'])
            ->get('/')
            ->assertSee('مشکلی پیش آمد.')
            ->assertSee('role="alert"', false)
            ->assertDontSee('data-toast-autohide', false);
    }

    public function test_nothing_is_rendered_without_a_message(): void
    {
        $this->get('/')->assertOk()->assertDontSee('data-toast', false);
    }

    public function test_message_is_escaped(): void
    {
        $this->withSession(['success' => '<script>alert(1)</script>'])
            ->get('/')
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
