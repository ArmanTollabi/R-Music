<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Comment;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use App\Support\Persian;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * درستی عددهای صفحه‌ی آمار: روز تهران، مرز نیمه‌شب، دوره‌ی قبل، بازه‌ی هفتگی و ثابت‌بودن نتیجه.
 * «اکنون» روی ۱۸ آذر ۱۴۰۵ ساعت ۱۳:۳۰ تهران (۱۰:۰۰ UTC) ثابت است.
 */
class StatsOverviewTest extends TestCase
{
    use RefreshDatabase;

    private User $creator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-12-09 10:00:00', 'UTC'));

        $this->creator = User::factory()->create(['created_at' => $this->at('2025-01-01 00:00:00')]);
        $this->creator->forceFill(['role' => Role::Creator->value])->save();
    }

    protected function tearDown(): void
    {
        $this->travelBack();

        parent::tearDown();
    }

    /** لحظه‌ی UTC را به منطقه‌ی ذخیره‌سازی برنامه می‌برد (UTC) تا مقدار ذخیره‌شده همان باشد. */
    private function at(string $utc): Carbon
    {
        return Carbon::parse($utc, 'UTC')->setTimezone(config('app.timezone'));
    }

    private function kpis(int $range = 7): \Illuminate\Support\Collection
    {
        return collect($this->actingAs($this->creator)->getJson('/admin/stats/data?range='.$range)->assertOk()->json('kpis'))->keyBy('key');
    }

    private function seedUsers(): void
    {
        foreach (['2026-12-09 05:00:00', '2026-12-08 21:00:00', '2026-12-08 20:00:00', '2026-11-28 09:00:00', '2026-11-01 09:00:00'] as $time) {
            User::factory()->create(['created_at' => $this->at($time)]);
        }
    }

    public function test_days_follow_tehran_midnight_not_utc(): void
    {
        $this->seedUsers();

        $users = $this->kpis(7)['users'];

        // ۲۱:۳۰ UTC روز ۸ = ۰۰:۳۰ تهران روز ۹ (همراه با ۰۸:۳۰ تهران) و ۲۰:۰۰ UTC = ۲۳:۳۰ تهران روز ۸.
        $this->assertSame([0, 0, 0, 0, 0, 1, 2], $users['series']);
        $this->assertSame(3, $users['value']);
        $this->assertSame(6, $users['total']);
    }

    public function test_change_is_measured_against_the_previous_period(): void
    {
        $this->seedUsers();

        $users = $this->kpis(7)['users'];

        $this->assertSame(1, $users['previous']);
        $this->assertSame(200, $users['delta']['percent']);
        $this->assertSame('up', $users['delta']['direction']);
        $this->assertSame('+'.Persian::digits(200).'٪', $users['delta']['display']);
    }

    public function test_labels_and_titles_start_on_the_first_day_of_the_range(): void
    {
        $data = $this->actingAs($this->creator)->getJson('/admin/stats/data?range=7')->assertOk()->json();

        $first = Carbon::parse('2026-12-03', 'Asia/Tehran');
        $last = Carbon::parse('2026-12-09', 'Asia/Tehran');

        $this->assertCount(7, $data['activity']['labels']);
        $this->assertSame(Persian::date($first, 'j F'), $data['activity']['labels'][0]);
        $this->assertSame(Persian::date($last, 'j F'), $data['activity']['labels'][6]);
        $this->assertSame(Persian::date($last, 'j F Y'), $data['activity']['titles'][6]);
        $this->assertSame('day', $data['range']['granularity']);
    }

    public function test_the_yearly_range_is_weekly_and_keeps_every_row(): void
    {
        $this->seedUsers();

        $data = $this->actingAs($this->creator)->getJson('/admin/stats/data?range=365')->assertOk()->json();
        $users = collect($data['activity']['datasets'])->keyBy('key')['users'];

        $this->assertSame('week', $data['range']['granularity']);
        $this->assertCount(53, $data['activity']['labels']);
        $this->assertCount(53, $users['data']);
        $this->assertSame(5, array_sum($users['data']));
        // آخرین هفته = ۷ روز اخیر (۹ تا ۳ آذر روز میلادی ۳ تا ۹ دسامبر): سه کاربر.
        $this->assertSame(3, $users['data'][52]);
        $this->assertSame(5, $users['total']);
    }

    public function test_unknown_ranges_fall_back_to_thirty_days(): void
    {
        foreach (['999', 'abc', '', '0', '-7'] as $value) {
            $this->assertSame(30, $this->actingAs($this->creator)->getJson('/admin/stats/data?range='.$value)->json('range.days'), $value);
        }

        $this->assertSame(90, $this->actingAs($this->creator)->getJson('/admin/stats/data?range=90')->json('range.days'));
        $this->assertSame(30, $this->actingAs($this->creator)->getJson('/admin/stats/data')->json('range.days'));
    }

    public function test_likes_add_song_and_playlist_likes(): void
    {
        $song = Song::factory()->draft()->create();
        $playlist = Playlist::factory()->create(['user_id' => $this->creator->id]);
        $now = $this->at('2026-12-09 08:00:00');

        DB::table('song_likes')->insert([
            ['user_id' => $this->creator->id, 'song_id' => $song->id, 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('playlist_likes')->insert([
            ['user_id' => $this->creator->id, 'playlist_id' => $playlist->id, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $likes = $this->kpis(7)['likes'];

        $this->assertSame(2, $likes['value']);
        $this->assertSame(2, $likes['series'][6]);
        $this->assertSame(2, $likes['total']);
    }

    public function test_songs_count_only_published_ones_by_their_publish_day(): void
    {
        Song::factory()->create(['published_at' => $this->at('2026-12-09 06:00:00')]);
        Song::factory()->create(['published_at' => $this->at('2026-12-06 06:00:00')]);
        Song::factory()->draft()->create();
        Song::factory()->create(['published_at' => $this->at('2026-12-20 06:00:00')]); // زمان‌بندی‌شده برای آینده

        $songs = $this->kpis(7)['songs'];

        $this->assertSame(2, $songs['value']);
        $this->assertSame(2, $songs['total']);
        $this->assertSame(1, $songs['series'][6]);
        $this->assertSame(1, $songs['series'][3]);
    }

    public function test_comment_status_counts_and_percentages(): void
    {
        $song = Song::factory()->draft()->create();

        foreach (['approved', 'approved', 'approved', 'pending'] as $status) {
            Comment::factory()->create(['song_id' => $song->id, 'user_id' => $this->creator->id, 'status' => $status, 'created_at' => $this->at('2026-12-09 07:00:00')]);
        }

        $data = $this->actingAs($this->creator)->getJson('/admin/stats/data?range=7')->assertOk()->json();
        $items = collect($data['comments']['items'])->keyBy('key');

        $this->assertSame(4, $data['comments']['total']);
        $this->assertSame(3, $items['approved']['value']);
        $this->assertSame(75, $items['approved']['percent']);
        $this->assertSame(1, $items['pending']['value']);
        $this->assertSame(25, $items['pending']['percent']);
        $this->assertSame(1, collect($data['kpis'])->keyBy('key')['pending']['value']);
        $this->assertContains('pending', array_column($data['insights'], 'key'));
    }

    public function test_an_empty_site_gives_zeros_and_a_clear_message(): void
    {
        $data = $this->actingAs($this->creator)->getJson('/admin/stats/data?range=30')->assertOk()->json();

        foreach (['users', 'songs', 'comments', 'likes', 'playlists'] as $key) {
            $kpi = collect($data['kpis'])->keyBy('key')[$key];
            $this->assertSame(0, $kpi['value'], $key);
            $this->assertSame('flat', $kpi['delta']['direction'], $key);
            $this->assertSame(array_fill(0, 30, 0), $kpi['series'], $key);
        }

        $this->assertSame(0, $data['comments']['total']);
        $this->assertSame(['empty'], array_column($data['insights'], 'key'));
    }

    public function test_a_new_activity_after_a_quiet_period_is_marked_new(): void
    {
        User::factory()->create(['created_at' => $this->at('2026-12-09 05:00:00')]);

        $delta = $this->kpis(7)['users']['delta'];

        $this->assertSame('up', $delta['direction']);
        $this->assertNull($delta['percent']);
        $this->assertSame(__('admin.stats.delta.new'), $delta['display']);
    }

    public function test_the_same_request_always_returns_the_same_numbers(): void
    {
        $this->seedUsers();

        $first = $this->actingAs($this->creator)->getJson('/admin/stats/data?range=30')->json();
        $second = $this->actingAs($this->creator)->getJson('/admin/stats/data?range=30')->json();

        $this->assertSame($first, $second);
    }

    public function test_the_page_embeds_the_same_data_the_endpoint_returns(): void
    {
        $this->seedUsers();

        $page = $this->actingAs($this->creator)->get('/admin/stats?range=30')->assertOk();
        $json = $this->actingAs($this->creator)->getJson('/admin/stats/data?range=30')->json();

        $page->assertViewHas('stats', fn (array $stats) => $stats === $json);
        $page->assertSee('data-initial', false);
        $page->assertSee($json['kpis'][0]['display']);
        $page->assertDontSee('data-count-to', false);
    }

    public function test_the_endpoint_is_private_and_never_cached(): void
    {
        $response = $this->actingAs($this->creator)->getJson('/admin/stats/data')->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        $author = User::factory()->create();
        $author->forceFill(['role' => Role::Author->value])->save();
        $this->actingAs($author)->getJson('/admin/stats/data')->assertForbidden();
    }

    public function test_guests_cannot_read_the_data(): void
    {
        auth()->logout();

        $this->get('/admin/stats/data')->assertRedirect(route('login'));
    }
}
