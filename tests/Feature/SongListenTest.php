<?php

namespace Tests\Feature;

use App\Models\Song;
use App\Models\SongFile;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SongListenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function song(array $attributes = [], bool $withFile = true): Song
    {
        $song = Song::factory()->create($attributes);

        if ($withFile) {
            $path = 'songs/'.$song->id.'.mp3';
            Storage::disk('public')->put($path, 'x');
            SongFile::create(['song_id' => $song->id, 'quality' => 128, 'path' => $path, 'size_bytes' => 10]);
        }

        return $song;
    }

    public function test_traffic_tables_store_counters_only(): void
    {
        $daily = Schema::getColumnListing('song_daily_stats');
        $hours = Schema::getColumnListing('listen_hour_stats');

        $this->assertNotContains('user_id', $daily);
        $this->assertNotContains('ip', $daily);
        $this->assertNotContains('user_id', $hours);
        $this->assertNotContains('ip', $hours);
    }

    public function test_a_qualified_listen_is_one_daily_row_and_splits_radio_from_normal(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 10:00:00', 'UTC'));
        $song = $this->song();

        $this->postJson(route('songs.listens', $song), ['source' => 'play'])->assertOk()->assertExactJson(['ok' => true]);
        $this->postJson(route('songs.listens', $song), ['source' => 'radio'])->assertOk();

        $this->assertSame(1, DB::table('song_daily_stats')->count());
        $row = DB::table('song_daily_stats')->first();
        $this->assertStringStartsWith('2026-12-09', (string) $row->day);
        $this->assertSame(1, (int) $row->plays);
        $this->assertSame(1, (int) $row->radio_plays);
        $this->assertSame(0, (int) $row->downloads);

        $hour = DB::table('listen_hour_stats')->first();
        $this->assertSame(13, (int) $hour->hour);
        $this->assertSame(2, (int) $hour->plays);
        $this->assertSame(1, (int) $hour->radio_plays);

        $this->travelBack();
    }

    public function test_tehran_midnight_lands_on_the_next_local_day(): void
    {
        // ۲۰:۴۰ UTC = ۰۰:۱۰ روز بعد به وقت تهران
        $this->travelTo(Carbon::parse('2026-12-09 20:40:00', 'UTC'));
        $song = $this->song();

        $this->postJson(route('songs.listens', $song), ['source' => 'play'])->assertOk();

        $row = DB::table('song_daily_stats')->first();
        $this->assertStringStartsWith('2026-12-10', (string) $row->day);
        $this->assertSame(0, (int) DB::table('listen_hour_stats')->value('hour'));

        $this->travelBack();
    }

    public function test_download_increments_the_same_daily_row_and_ignores_missing_files(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 10:00:00', 'UTC'));
        $song = $this->song();

        $this->get(route('songs.download', [$song, 128]))->assertOk();
        $this->get(route('songs.download', [$song, 128]))->assertOk();
        $this->get(route('songs.download', [$song, 320]))->assertNotFound();

        $this->assertSame(1, DB::table('song_daily_stats')->count());
        $this->assertSame(2, (int) DB::table('song_daily_stats')->value('downloads'));
        $this->assertSame(0, (int) DB::table('song_daily_stats')->value('plays'));
        $this->assertSame(0, DB::table('listen_hour_stats')->count());

        $this->travelBack();
    }

    public function test_unpublished_song_or_bad_source_is_not_counted(): void
    {
        $draft = $this->song(['published_at' => null]);
        $empty = $this->song([], false);
        $song = $this->song();

        $this->postJson(route('songs.listens', $draft), ['source' => 'play'])->assertNotFound();
        $this->postJson(route('songs.listens', $empty), ['source' => 'play'])->assertNotFound();
        $this->postJson(route('songs.listens', $song), [])->assertUnprocessable();
        $this->postJson(route('songs.listens', $song), ['source' => 'stream'])->assertUnprocessable();
        $this->get(route('songs.download', [$draft, 128]))->assertNotFound();

        $this->assertSame(0, DB::table('song_daily_stats')->count());
    }

    public function test_listen_endpoint_is_throttled(): void
    {
        $song = $this->song();

        for ($i = 0; $i < 60; $i++) {
            $this->postJson(route('songs.listens', $song), ['source' => 'play'])->assertOk();
        }

        $this->postJson(route('songs.listens', $song), ['source' => 'play'])->assertTooManyRequests();
        $this->assertSame(60, (int) DB::table('song_daily_stats')->value('plays'));
    }
}
