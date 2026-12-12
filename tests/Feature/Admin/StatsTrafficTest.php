<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Artist;
use App\Models\Song;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * آمار شنیدن و دانلود. «اکنون» ۱۸ آذر ۱۴۰۵ ساعت ۱۳:۳۰ تهران است (۹ دسامبر ۲۰۲۶، ۱۰:۰۰ UTC، چهارشنبه).
 */
class StatsTrafficTest extends TestCase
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

    private function song(string $title): Song
    {
        return Song::factory()->create(['title' => $title, 'published_at' => Carbon::parse('2026-12-01 08:00:00', 'UTC')]);
    }

    private function recordDaily(Song $song, string $day, int $plays, int $radio, int $downloads): void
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

    private function traffic(int $range = 7): array
    {
        return $this->actingAs($this->creator)->getJson('/admin/stats/data?range='.$range)->assertOk()->json('traffic');
    }

    public function test_top_songs_share_and_heatmap_use_the_selected_tehran_range(): void
    {
        $first = $this->song('اول');
        $second = $this->song('دوم');
        $old = $this->song('قدیمی');
        $artist = Artist::factory()->create(['name' => 'خواننده الف']);
        $first->artists()->attach($artist->id, ['position' => 1]);

        $this->recordDaily($first, '2026-12-08', 3, 1, 2);
        $this->recordDaily($second, '2026-12-09', 1, 0, 0);
        $this->recordDaily($old, '2026-12-02', 9, 0, 0);
        $this->hour('2026-12-09', 13, 5);
        $this->hour('2026-12-08', 0, 2);
        $this->hour('2026-12-02', 22, 8);

        $traffic = $this->traffic(7);

        $this->assertSame(4, $traffic['plays']);
        $this->assertSame(1, $traffic['radio_plays']);
        $this->assertSame(5, $traffic['listens']);
        $this->assertSame(2, $traffic['downloads']);
        $this->assertSame(80, $traffic['share']['items'][0]['percent']);
        $this->assertSame(20, $traffic['share']['items'][1]['percent']);
        $this->assertSame('play', $traffic['share']['items'][0]['key']);
        $this->assertSame('radio', $traffic['share']['items'][1]['key']);

        $items = $traffic['top_songs']['items'];
        $this->assertSame([$first->id, $second->id], array_column($items, 'id'));
        $this->assertSame(4, $items[0]['value']);
        $this->assertSame(100, $items[0]['percent']);
        $this->assertSame('خواننده الف', $items[0]['subtitle']);
        $this->assertSame(route('admin.songs.edit', $first), $items[0]['href']);
        $this->assertStringContainsString('۲', $items[0]['extra']);

        $this->assertSame(7, $traffic['heatmap']['total']);
        $this->assertSame(5, $traffic['heatmap']['cells'][4][13]);
        $this->assertSame(2, $traffic['heatmap']['cells'][3][0]);
        $this->assertSame(4, $traffic['heatmap']['peak']['weekday']);
        $this->assertSame(13, $traffic['heatmap']['peak']['hour']);
        $this->assertSame('چهارشنبه', $traffic['heatmap']['peak']['weekday_label']);
    }

    public function test_downloads_alone_do_not_enter_the_played_list(): void
    {
        $song = $this->song('فقط دانلود');
        $this->recordDaily($song, '2026-12-09', 0, 0, 3);

        $traffic = $this->traffic(7);

        $this->assertSame([], $traffic['top_songs']['items']);
        $this->assertSame(3, $traffic['downloads']);
        $this->assertSame(0, $traffic['listens']);
        $this->assertNull($traffic['heatmap']['peak']);
    }

    public function test_the_page_and_the_endpoint_share_one_traffic_payload(): void
    {
        $page = $this->actingAs($this->creator)->get('/admin/stats?range=7')->assertOk();
        $fromEndpoint = $this->traffic(7);

        $this->assertSame($fromEndpoint, $page->viewData('stats')['traffic']);

        $html = $page->getContent();
        $this->assertSame(1, preg_match("/data-initial='([^']*)'/", $html, $match));
        $initial = json_decode(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5), true);

        $this->assertIsArray($initial);
        $this->assertSame($fromEndpoint, $initial['traffic']);
    }
}
