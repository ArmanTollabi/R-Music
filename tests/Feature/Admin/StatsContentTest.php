<?php

namespace Tests\Feature\Admin;

use App\Enums\CommentStatus;
use App\Enums\Role;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Song;
use App\Models\SongFile;
use App\Models\User;
use App\Support\Persian;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * بینش محتوا در صفحه‌ی آمار. «اکنون» روی ۱۸ آذر ۱۴۰۵ ساعت ۱۳:۳۰ تهران (۹ دسامبر ۲۰۲۶، ۱۰:۰۰ UTC، چهارشنبه) ثابت است.
 */
class StatsContentTest extends TestCase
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

    private function at(string $utc): Carbon
    {
        return Carbon::parse($utc, 'UTC')->setTimezone(config('app.timezone'));
    }

    private function content(int $range = 30): array
    {
        return $this->actingAs($this->creator)->getJson('/admin/stats/data?range='.$range)->assertOk()->json('content');
    }

    private function like(Song $song, string $utc): void
    {
        $user = User::factory()->create();
        $time = $this->at($utc);

        DB::table('song_likes')->insert(['user_id' => $user->id, 'song_id' => $song->id, 'created_at' => $time, 'updated_at' => $time]);
    }

    private function published(array $attributes = []): Song
    {
        return Song::factory()->create($attributes + ['published_at' => $this->at('2026-12-01 08:00:00')]);
    }

    public function test_top_songs_are_ranked_by_likes_inside_the_range(): void
    {
        $first = $this->published(['title' => 'اول']);
        $second = $this->published(['title' => 'دوم']);
        $old = $this->published(['title' => 'قدیمی']);

        foreach (['2026-12-08 09:00:00', '2026-12-07 09:00:00', '2026-12-06 09:00:00'] as $time) {
            $this->like($first, $time);
        }
        $this->like($second, '2026-12-08 09:00:00');
        $this->like($old, '2026-10-01 09:00:00');

        $artist = Artist::factory()->create(['name' => 'خواننده']);
        $first->artists()->attach($artist->id, ['position' => 0]);

        $items = $this->content(30)['top_songs']['items'];

        $this->assertSame(['اول', 'دوم'], array_column($items, 'title'));
        $this->assertSame([3, 1], array_column($items, 'value'));
        $this->assertSame([100, 33], array_column($items, 'percent'));
        $this->assertSame('خواننده', $items[0]['subtitle']);
        $this->assertSame(route('admin.songs.edit', $first->id), $items[0]['href']);
        $this->assertSame(Persian::digits(3), $items[0]['display']);
    }

    public function test_equal_likes_are_ordered_by_id_so_the_list_never_reshuffles(): void
    {
        $a = $this->published(['title' => 'الف']);
        $b = $this->published(['title' => 'ب']);

        $this->like($b, '2026-12-08 09:00:00');
        $this->like($a, '2026-12-08 09:00:00');

        $first = $this->content()['top_songs']['items'];

        $this->assertSame(['الف', 'ب'], array_column($first, 'title'));
        $this->assertSame($first, $this->content()['top_songs']['items']);
    }

    public function test_top_artists_add_likes_across_their_songs(): void
    {
        $artist = Artist::factory()->create(['name' => 'پرطرفدار']);
        $other = Artist::factory()->create(['name' => 'کم‌طرفدار']);

        $one = $this->published();
        $two = $this->published();
        $three = $this->published();

        $one->artists()->attach($artist->id, ['position' => 0]);
        $two->artists()->attach($artist->id, ['position' => 0]);
        $three->artists()->attach($other->id, ['position' => 0]);

        $this->like($one, '2026-12-08 09:00:00');
        $this->like($two, '2026-12-08 09:00:00');
        $this->like($three, '2026-12-08 09:00:00');

        $items = $this->content()['top_artists']['items'];

        $this->assertSame(['پرطرفدار', 'کم‌طرفدار'], array_column($items, 'title'));
        $this->assertSame([2, 1], array_column($items, 'value'));
        $this->assertSame([100, 50], array_column($items, 'percent'));
    }

    public function test_top_commenters_count_only_approved_comments_in_the_range(): void
    {
        $song = $this->published();
        $talker = User::factory()->create(['name' => 'پرحرف']);
        $quiet = User::factory()->create(['name' => 'کم‌حرف']);

        $make = fn (User $user, CommentStatus $status, string $utc) => Comment::factory()->create([
            'song_id' => $song->id, 'user_id' => $user->id, 'status' => $status, 'created_at' => $this->at($utc),
        ]);

        $make($talker, CommentStatus::Approved, '2026-12-08 09:00:00');
        $make($talker, CommentStatus::Approved, '2026-12-07 09:00:00');
        $make($talker, CommentStatus::Pending, '2026-12-07 09:00:00');
        $make($talker, CommentStatus::Approved, '2026-09-01 09:00:00');
        $make($quiet, CommentStatus::Approved, '2026-12-08 09:00:00');

        $items = $this->content(30)['top_commenters']['items'];

        $this->assertSame(['پرحرف', 'کم‌حرف'], array_column($items, 'title'));
        $this->assertSame([2, 1], array_column($items, 'value'));
        $this->assertNull($items[0]['href']);
    }

    public function test_comment_funnel_counts_and_percentages(): void
    {
        $song = $this->published();

        $parent = Comment::factory()->approved()->create(['song_id' => $song->id, 'created_at' => $this->at('2026-12-08 09:00:00')]);
        Comment::factory()->replyTo($parent)->approved()->create(['created_at' => $this->at('2026-12-08 10:00:00')]);
        Comment::factory()->create(['song_id' => $song->id, 'created_at' => $this->at('2026-12-08 11:00:00')]);
        Comment::factory()->create(['song_id' => $song->id, 'created_at' => $this->at('2026-12-08 12:00:00')]);
        Comment::factory()->create(['song_id' => $song->id, 'created_at' => $this->at('2026-06-01 12:00:00')]);

        $funnel = $this->content(30)['funnel'];
        $items = collect($funnel['items'])->keyBy('key');

        $this->assertSame(4, $funnel['total']);
        $this->assertSame(4, $items['submitted']['value']);
        $this->assertSame(2, $items['approved']['value']);
        $this->assertSame(2, $items['pending']['value']);
        $this->assertSame(1, $items['replies']['value']);
        $this->assertSame(50, $items['approved']['percent']);
        $this->assertSame(25, $items['replies']['percent']);
        $this->assertSame(Persian::digits(50).'٪', $items['approved']['percent_display']);
    }

    public function test_growth_is_cumulative_and_starts_from_the_library_before_the_range(): void
    {
        $this->published(['published_at' => $this->at('2026-10-01 08:00:00')]);
        $this->published(['published_at' => $this->at('2026-10-02 08:00:00')]);
        $this->published(['published_at' => $this->at('2026-12-08 21:00:00')]); // ۰۰:۳۰ تهران، ۹ دسامبر
        $this->published(['published_at' => $this->at('2026-12-09 09:00:00')]);
        Song::factory()->draft()->create();

        $growth = $this->content(7)['growth'];

        $this->assertCount(7, $growth['data']);
        $this->assertSame(2, $growth['start']);
        $this->assertSame(4, $growth['end']);
        $this->assertSame(2, $growth['added']);
        $this->assertSame([2, 2, 2, 2, 2, 2, 4], $growth['data']);
        $this->assertSame(Persian::digits(4), $growth['end_display']);
    }

    public function test_the_yearly_growth_is_weekly(): void
    {
        $this->published(['published_at' => $this->at('2026-12-08 09:00:00')]);

        $growth = $this->content(365)['growth'];

        $this->assertCount(53, $growth['data']);
        $this->assertSame(1, $growth['data'][52]);
        $this->assertSame($growth['data'], collect($growth['data'])->sort()->values()->all());
    }

    public function test_categories_show_published_songs_per_category_and_the_uncategorized(): void
    {
        $pop = Category::factory()->create(['name' => 'پاپ']);
        $rock = Category::factory()->create(['name' => 'راک']);

        $a = $this->published();
        $b = $this->published();
        $this->published();
        $draft = Song::factory()->draft()->create();

        $a->categories()->attach([$pop->id, $rock->id]);
        $b->categories()->attach($pop->id);
        $draft->categories()->attach($rock->id);

        $categories = $this->content()['categories'];

        $this->assertSame(3, $categories['total']);
        $this->assertSame(['پاپ', 'راک'], array_column($categories['items'], 'title'));
        $this->assertSame([2, 1], array_column($categories['items'], 'value'));
        $this->assertSame([67, 33], array_column($categories['items'], 'percent'));
        $this->assertSame(1, $categories['uncategorized']);
    }

    public function test_the_heatmap_uses_tehran_weekday_and_hour(): void
    {
        $this->published(['published_at' => $this->at('2026-12-09 10:00:00')]); // چهارشنبه ۱۳:۳۰ تهران
        $this->published(['published_at' => $this->at('2026-12-09 09:00:00')]); // چهارشنبه ۱۲:۳۰
        $this->published(['published_at' => $this->at('2026-12-08 21:00:00')]); // چهارشنبه ۰۰:۳۰ (روز بعد در تهران)
        $this->published(['published_at' => $this->at('2026-12-05 08:00:00')]); // شنبه ۱۱:۳۰
        Song::factory()->draft()->create();

        $heatmap = $this->content()['heatmap'];

        $this->assertCount(7, $heatmap['cells']);
        $this->assertCount(24, $heatmap['cells'][0]);
        $this->assertSame(1, $heatmap['cells'][4][13]);
        $this->assertSame(1, $heatmap['cells'][4][12]);
        $this->assertSame(1, $heatmap['cells'][4][0]);
        $this->assertSame(1, $heatmap['cells'][0][11]);
        $this->assertSame(4, $heatmap['total']);
        $this->assertSame(1, $heatmap['max']);
        $this->assertSame('شنبه', $heatmap['weekdays'][0]);
        $this->assertSame('جمعه', $heatmap['weekdays'][6]);
    }

    public function test_the_heatmap_peak_is_the_busiest_slot(): void
    {
        $this->published(['published_at' => $this->at('2026-12-09 10:00:00')]);
        $this->published(['published_at' => $this->at('2026-12-02 10:15:00')]); // همان ساعت، یک هفته قبل

        $peak = $this->content()['heatmap']['peak'];

        $this->assertSame(4, $peak['weekday']);
        $this->assertSame(13, $peak['hour']);
        $this->assertSame(2, $peak['value']);
        $this->assertSame('چهارشنبه', $peak['weekday_label']);
        $this->assertSame(Persian::digits('13').':۰۰', $peak['hour_display']);
    }

    public function test_file_sizes_are_summed_per_quality(): void
    {
        $one = $this->published();
        $two = $this->published();

        SongFile::create(['song_id' => $one->id, 'quality' => 128, 'path' => 'a.mp3', 'size_bytes' => 2 * 1024 * 1024]);
        SongFile::create(['song_id' => $two->id, 'quality' => 128, 'path' => 'b.mp3', 'size_bytes' => 4 * 1024 * 1024]);
        SongFile::create(['song_id' => $one->id, 'quality' => 320, 'path' => 'c.mp3', 'size_bytes' => 10 * 1024 * 1024]);
        SongFile::create(['song_id' => $two->id, 'quality' => 320, 'path' => 'd.mp3', 'size_bytes' => null]);

        $quality = collect($this->content()['quality']['items'])->keyBy('key');

        $this->assertSame(2, $quality['128']['files']);
        $this->assertSame(6 * 1024 * 1024, $quality['128']['bytes']);
        $this->assertSame(Persian::digits('6٫0').' مگابایت', $quality['128']['size_display']);
        $this->assertSame(Persian::digits('3٫0').' مگابایت', $quality['128']['average_display']);
        // فایل بدون حجم در میانگین حساب نمی‌شود.
        $this->assertSame(2, $quality['320']['files']);
        $this->assertSame(Persian::digits('10٫0').' مگابایت', $quality['320']['average_display']);
        $this->assertSame(100, $quality['320']['percent']);
        $this->assertSame(60, $quality['128']['percent']);
    }

    public function test_library_health_lists_only_published_songs_with_a_missing_piece(): void
    {
        $complete = $this->published(['title' => 'کامل', 'cover_path' => 'c.webp', 'lyrics' => 'متن']);
        SongFile::create(['song_id' => $complete->id, 'quality' => 320, 'path' => 'x.mp3', 'size_bytes' => 1]);

        $bare = $this->published(['title' => 'ناقص', 'cover_path' => null, 'lyrics' => '']);
        $lowOnly = $this->published(['title' => 'فقط۱۲۸', 'cover_path' => 'c.webp', 'lyrics' => 'متن']);
        SongFile::create(['song_id' => $lowOnly->id, 'quality' => 128, 'path' => 'y.mp3', 'size_bytes' => 1]);
        Song::factory()->draft()->create(['cover_path' => null, 'lyrics' => null]);

        $health = $this->content()['health'];
        $items = collect($health['items'])->keyBy('key');

        $this->assertSame(1, $items['no_cover']['count']);
        $this->assertSame(1, $items['no_lyrics']['count']);
        $this->assertSame(1, $items['no_audio']['count']);
        $this->assertSame(1, $items['no_hq']['count']);
        $this->assertSame(4, $health['total']);
        $this->assertSame('ناقص', $items['no_cover']['songs'][0]['title']);
        $this->assertSame(route('admin.songs.edit', $bare->id), $items['no_cover']['songs'][0]['href']);
        $this->assertSame('فقط۱۲۸', $items['no_hq']['songs'][0]['title']);
        $this->assertSame(0, $items['no_cover']['more']);
    }

    public function test_health_previews_five_songs_and_counts_the_rest(): void
    {
        for ($i = 0; $i < 7; $i++) {
            $this->published(['cover_path' => null]);
        }

        $item = collect($this->content()['health']['items'])->keyBy('key')['no_cover'];

        $this->assertSame(7, $item['count']);
        $this->assertCount(5, $item['songs']);
        $this->assertSame(2, $item['more']);
    }

    public function test_an_empty_site_returns_zeros_without_errors(): void
    {
        $content = $this->content(7);

        $this->assertSame([], $content['top_songs']['items']);
        $this->assertSame([], $content['top_artists']['items']);
        $this->assertSame([], $content['top_commenters']['items']);
        $this->assertSame(0, $content['funnel']['total']);
        $this->assertSame([0, 0, 0, 0], array_column($content['funnel']['items'], 'percent'));
        $this->assertSame([0, 0, 0, 0, 0, 0, 0], $content['growth']['data']);
        $this->assertSame([], $content['categories']['items']);
        $this->assertSame(0, $content['heatmap']['max']);
        $this->assertNull($content['heatmap']['peak']);
        $this->assertSame('—', $content['quality']['items'][0]['size_display']);
        $this->assertSame(0, $content['health']['total']);
    }

    public function test_the_page_and_the_endpoint_share_one_content_payload(): void
    {
        $song = $this->published();
        $this->like($song, '2026-12-08 09:00:00');

        $page = $this->actingAs($this->creator)->get('/admin/stats?range=30');
        $page->assertOk();

        $this->assertSame(
            $this->content(30),
            $page->viewData('stats')['content'],
        );
    }

    public function test_the_content_is_stable_between_requests(): void
    {
        $song = $this->published();
        $this->like($song, '2026-12-08 09:00:00');

        $this->assertSame($this->content(30), $this->content(30));
    }
}
