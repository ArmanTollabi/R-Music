<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Song;
use App\Models\User;
use App\Support\Persian;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * پنل «همین حالا». اکنون ۱۸ آذر ۱۴۰۵ ساعت ۱۳:۳۰ تهران است (۹ دسامبر ۲۰۲۶، ۱۰:۰۰ UTC).
 */
class StatsLiveTest extends TestCase
{
    use RefreshDatabase;

    private User $creator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-12-09 10:00:00', 'UTC'));

        $this->creator = User::factory()->create();
        $this->creator->forceFill(['role' => Role::Creator->value])->save();
    }

    protected function tearDown(): void
    {
        $this->travelBack();

        parent::tearDown();
    }

    private function daily(Song $song, string $day, int $plays, int $radio, int $downloads): void
    {
        $now = now();

        DB::table('song_daily_stats')->insert([
            'song_id' => $song->id,
            'day' => $day,
            'plays' => $plays,
            'radio_plays' => $radio,
            'downloads' => $downloads,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function hour(string $day, int $hour, int $plays): void
    {
        $now = now();

        DB::table('listen_hour_stats')->insert([
            'day' => $day,
            'hour' => $hour,
            'plays' => $plays,
            'radio_plays' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function test_today_tehran_counts_ignore_other_days_and_name_the_top_song(): void
    {
        $first = Song::factory()->create(['title' => 'اول', 'published_at' => Carbon::parse('2026-12-01 08:00:00', 'UTC')]);
        $second = Song::factory()->create(['title' => 'دوم', 'published_at' => Carbon::parse('2026-12-01 08:00:00', 'UTC')]);

        $this->daily($first, '2026-12-09', 3, 1, 2);
        $this->daily($second, '2026-12-09', 1, 0, 0);
        $this->daily($first, '2026-12-08', 40, 0, 9);
        $this->hour('2026-12-09', 13, 4);
        $this->hour('2026-12-09', 8, 2);
        $this->hour('2026-12-08', 22, 9);

        $live = $this->actingAs($this->creator)->getJson('/admin/stats/live')->assertOk()->json();

        $this->assertSame('2026-12-09', $live['day']);
        $this->assertSame(Persian::digits('13:30'), $live['clock']);
        $this->assertSame(13, $live['hour']);
        $this->assertSame(5, $live['listens']);
        $this->assertSame(1, $live['radio_plays']);
        $this->assertSame(2, $live['downloads']);
        $this->assertSame(4, $live['hour_plays']);
        $this->assertSame(4, $live['hours'][13]);
        $this->assertSame(2, $live['hours'][8]);
        $this->assertSame(0, $live['hours'][22]);
        $this->assertFalse($live['empty']);
        $this->assertSame('اول', $live['top']['title']);
        $this->assertSame(route('admin.songs.edit', $first), $live['top']['href']);
        $this->assertSame('۵', $live['listens_display']);
    }

    public function test_an_empty_day_is_marked_empty_and_the_page_embeds_the_same_snapshot(): void
    {
        $live = $this->actingAs($this->creator)->getJson('/admin/stats/live')->assertOk();
        $live->assertJsonPath('empty', true);
        $live->assertJsonPath('listens', 0);
        $live->assertJsonPath('top', null);
        $this->assertStringContainsString('no-store', $live->headers->get('Cache-Control'));

        $page = $this->actingAs($this->creator)->get('/admin/stats')->assertOk();
        $page->assertSee(__('stats_live.title'), false);
        $page->assertSee('data-stats-live', false);
        $page->assertSee('data-live-empty', false);
        $page->assertSee(__('stats_live.empty'), false);
        $this->assertSame($live->json(), $page->viewData('stats')['live']);
        $this->assertSame($live->json(), $this->actingAs($this->creator)->getJson('/admin/stats/data')->json('live'));
    }

    public function test_only_the_creator_can_read_the_live_panel(): void
    {
        $author = User::factory()->create();
        $author->forceFill(['role' => Role::Author->value])->save();

        $this->actingAs($author)->getJson('/admin/stats/live')->assertForbidden();
        $this->actingAs($author)->get('/admin/stats')->assertForbidden();

        auth()->logout();

        $this->get('/admin/stats/live')->assertRedirect(route('login'));
    }
}
