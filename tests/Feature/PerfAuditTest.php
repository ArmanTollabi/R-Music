<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use App\Support\Perf\ImageAudit;
use App\Support\Perf\RouteProbe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PerfAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_runs_on_an_empty_site(): void
    {
        $this->artisan('perf:audit', ['--no-explain' => true, '--runs' => 1])
            ->expectsOutputToContain('home')
            ->assertSuccessful();
    }

    public function test_audit_covers_the_main_pages_and_is_read_only(): void
    {
        $song = Song::factory()->create();
        Album::factory()->create();
        $artist = Artist::factory()->create();
        $song->artists()->attach($artist->id, ['position' => 1]);
        Category::factory()->create();
        $playlist = Playlist::factory()->public()->create();
        $playlist->songs()->attach($song->id, ['position' => 1]);

        $before = [Song::count(), User::count(), DB::table('comments')->count()];

        $this->artisan('perf:audit', ['--no-explain' => true, '--runs' => 1])
            ->expectsOutputToContain('song show')
            ->expectsOutputToContain('album show')
            ->expectsOutputToContain('artist show')
            ->expectsOutputToContain('category show')
            ->expectsOutputToContain('playlist show')
            ->expectsOutputToContain('search results')
            ->assertSuccessful();

        $this->assertSame($before, [Song::count(), User::count(), DB::table('comments')->count()]);
    }

    public function test_probe_counts_queries_for_a_page(): void
    {
        $result = (new RouteProbe())->run(route('home', [], false), 1);

        $this->assertSame(200, $result['status']);
        $this->assertGreaterThan(0, $result['queries']);
        $this->assertGreaterThan(0, $result['kb']);
        $this->assertSame([], $result['duplicates']);
    }

    public function test_probe_flags_repeated_queries_as_n_plus_one(): void
    {
        Route::get('/_probe-n1', function () {
            foreach (range(1, 6) as $ignored) {
                DB::table('users')->count();
            }

            return 'ok';
        });

        $result = (new RouteProbe())->run('/_probe-n1', 1);

        $this->assertSame(6, $result['queries']);
        $this->assertSame(6, $result['duplicates'][0]['count']);
    }

    public function test_image_audit_reports_size_and_missing_files(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('افزونه‌ی GD لازم است.');
        }

        Storage::fake('public');

        $path = UploadedFile::fake()->image('c.jpg', 800, 800)->store('songs/covers', 'public');
        Song::factory()->create(['cover_path' => $path]);
        Song::factory()->create(['cover_path' => 'songs/covers/gone.jpg']);
        Song::factory()->create(['cover_path' => null]);

        $report = (new ImageAudit())->report();

        $this->assertSame(2, $report['songs']['total']);
        $this->assertSame(1, $report['songs']['missing']);
        $this->assertSame(800, $report['songs']['avg_px']);
        $this->assertSame(100, $report['songs']['wide_pct']);
        $this->assertArrayNotHasKey('albums', $report);
    }
}
