<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RadioPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_radio_page_keeps_every_hook_the_script_needs(): void
    {
        $response = $this->get(route('radio'))->assertOk();

        foreach ([
            'data-radio', 'data-radio-cover', 'data-radio-image', 'data-radio-title', 'data-radio-artists',
            'data-radio-status', 'data-radio-seek', 'data-radio-current', 'data-radio-duration',
            'data-radio-toggle', 'data-radio-prev', 'data-radio-next', 'data-radio-back', 'data-radio-forward',
            'data-icon-play', 'data-icon-pause', 'data-radio-upnext', 'data-radio-upnext-title', 'data-radio-upnext-artists',
            'data-radio-upnext-image', 'data-radio-recent', 'data-radio-recent-empty', 'data-msg-upnext-hint', 'data-msg-upnext-loading',
        ] as $hook) {
            $response->assertSee($hook, false);
        }

        $response->assertSee('data-source-url="'.route('radio').'"', false)
            ->assertSee('data-url="'.route('radio.next').'"', false)
            ->assertDontSee('data-radio-audio', false);
    }

    public function test_radio_page_has_the_station_scene(): void
    {
        $this->get(route('radio'))->assertOk()
            ->assertSee('class="onair"', false)
            ->assertSee('onair__vinyl', false)
            ->assertSee('onair__dial', false)
            ->assertSeeInOrder(['۸۸', '۹۲', '۹۶', '۱۰۰', '۱۰۴', '۱۰۸'])
            ->assertSee(__('site.radio.on_air'));
    }

    public function test_up_next_and_recent_blocks_start_in_their_idle_state(): void
    {
        $this->get(route('radio'))->assertOk()
            ->assertSee(__('site.radio.up_next'))
            ->assertSee(__('site.radio.recent'))
            ->assertSee(__('site.radio.up_next_hint'))
            ->assertSee(__('site.radio.recent_empty'))
            ->assertSee('data-radio-upnext aria-label="'.__('site.radio.play_up_next').'" disabled', false);
    }

    public function test_equalizer_has_32_decorative_bars_hidden_from_screen_readers(): void
    {
        $html = $this->get(route('radio'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<div class="onair__eq" aria-hidden="true" data-radio-eq>(\s*<span><\/span>){32}\s*<\/div>/', $html);
    }

    public function test_the_page_has_no_inline_style_or_script_of_its_own(): void
    {
        $html = $this->get(route('radio'))->assertOk()->getContent();
        $section = substr($html, (int) strpos($html, 'class="onair"'));
        $section = substr($section, 0, (int) strpos($section, '</section>'));

        $this->assertStringNotContainsString('style=', $section);
        $this->assertStringNotContainsString('<script', $section);
        $this->assertStringNotContainsString('<style', $section);
    }

    public function test_stylesheet_is_imported_uses_tokens_only_and_respects_reduced_motion(): void
    {
        $app = (string) file_get_contents(resource_path('css/app.css'));
        $css = (string) file_get_contents(resource_path('css/radio.css'));

        $this->assertStringContainsString("@import './radio.css';", $app);
        $this->assertDoesNotMatchRegularExpression('/#[0-9a-fA-F]{3,8}\b/', $css);
        $this->assertDoesNotMatchRegularExpression('/\brgba?\(/', $css);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $css);

        foreach (['onair-spin', 'onair-eq', 'onair-ripple', 'onair-tune'] as $animation) {
            $this->assertStringContainsString("@keyframes {$animation}", $css);
        }
    }
}
