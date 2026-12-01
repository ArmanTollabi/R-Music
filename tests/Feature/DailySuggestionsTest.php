<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\Song;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailySuggestionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set(Setting::DAILY_SUGGESTIONS_COUNT, 3);
        Song::factory()->count(30)->create();
    }

    private function suggestionIds(): array
    {
        return $this->get('/')->assertOk()->viewData('suggestions')->pluck('id')->all();
    }

    public function test_suggestions_do_not_change_on_refresh_within_the_same_day(): void
    {
        $this->travelTo(now('Asia/Tehran')->setDate(2026, 12, 1)->setTime(10, 0));

        $first = $this->suggestionIds();

        $this->assertCount(3, $first);
        $this->assertSame($first, $this->suggestionIds());
        $this->assertSame($first, $this->suggestionIds());

        $this->travelTo(now('Asia/Tehran')->setTime(23, 30));
        $this->assertSame($first, $this->suggestionIds());
    }

    public function test_suggestions_change_the_next_day_at_tehran_midnight(): void
    {
        $this->travelTo(now('Asia/Tehran')->setDate(2026, 12, 1)->setTime(23, 30));
        $before = $this->suggestionIds();

        $this->travelTo(now('Asia/Tehran')->setDate(2026, 12, 2)->setTime(0, 30));
        $after = $this->suggestionIds();

        $this->assertNotSame($before, $after);
    }

    public function test_suggestions_are_only_published_songs_and_follow_the_setting(): void
    {
        $draft = Song::factory()->draft()->create();

        $ids = $this->suggestionIds();

        $this->assertNotContains($draft->id, $ids);

        Setting::set(Setting::DAILY_SUGGESTIONS_COUNT, 5);
        $this->assertCount(5, $this->suggestionIds());
    }
}
