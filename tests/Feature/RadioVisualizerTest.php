<?php

namespace Tests\Feature;

use Tests\TestCase;

class RadioVisualizerTest extends TestCase
{
    public function test_visualizer_is_wired_to_the_equalizer_and_never_breaks_playback(): void
    {
        $js = (string) file_get_contents(resource_path('js/modules/radio-visualizer.js'));
        $radio = (string) file_get_contents(resource_path('js/modules/radio.js'));
        $engine = (string) file_get_contents(resource_path('js/modules/player/engine.js'));

        $this->assertStringContainsString("from './radio-visualizer.js'", $radio);
        $this->assertStringContainsString('[data-radio-eq]', $radio);
        $this->assertStringContainsString('return { audio, on,', $engine);
        // حفاظت‌ها: هم‌مبدأ بودن، اجرا شدن context، و کش گراف برای هر <audio>
        $this->assertStringContainsString('origin === win.location.origin', $js);
        $this->assertStringContainsString("context.state !== 'running'", $js);
        $this->assertStringContainsString('new WeakMap()', $js);
        $this->assertStringContainsString('prefers-reduced-motion', $js);
    }

    public function test_css_switches_off_the_fallback_animation_when_live(): void
    {
        $css = (string) file_get_contents(resource_path('css/radio.css'));

        $this->assertStringContainsString('.onair__eq:not(.is-live) span', $css);
        $this->assertStringContainsString('var(--level', $css);
    }
}
