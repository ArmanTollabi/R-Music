<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Song;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** خروجی CSV آمار. اکنون ۱۸ آذر ۱۴۰۵ ساعت ۱۳:۳۰ تهران است. */
class StatsExportTest extends TestCase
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

    public function test_the_csv_matches_the_page_numbers_and_is_not_cached(): void
    {
        $song = Song::factory()->create([
            'title' => '=1+1',
            'published_at' => Carbon::parse('2026-12-01 08:00:00', 'UTC'),
        ]);

        DB::table('song_daily_stats')->insert([
            'song_id' => $song->id,
            'day' => '2026-12-09',
            'plays' => 4,
            'radio_plays' => 1,
            'downloads' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($this->creator)->get('/admin/stats/export?range=7');

        $response->assertOk();
        $response->assertHeader('content-disposition', 'attachment; filename="stats-7.csv"');
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $csv = $response->getContent();
        $this->assertSame("\xEF\xBB\xBF", substr($csv, 0, 3));
        $this->assertStringContainsString('"بخش","عنوان","مقدار"', $csv);
        $this->assertStringContainsString('شنیدن', $csv);
        $this->assertStringContainsString('۵', $csv);
        $this->assertStringContainsString('۲', $csv);
        $this->assertStringContainsString("\"'=1+1\"", $csv);
        $this->assertStringNotContainsString("\"=1+1\"", $csv);
    }

    public function test_the_stats_page_offers_export_and_print(): void
    {
        $page = $this->actingAs($this->creator)->get('/admin/stats?range=30')->assertOk();

        $page->assertSee(__('stats_export.download'), false);
        $page->assertSee(__('stats_export.print'), false);
        $page->assertSee('data-stats-print', false);
        $page->assertSee('/admin/stats/export?range=30', false);
    }

    public function test_only_the_creator_can_download_the_csv(): void
    {
        $author = User::factory()->create();
        $author->forceFill(['role' => Role::Author->value])->save();

        $this->actingAs($author)->get('/admin/stats/export')->assertForbidden();

        auth()->logout();

        $this->get('/admin/stats/export')->assertRedirect(route('login'));
    }
}
