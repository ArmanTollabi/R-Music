<?php

namespace Tests\Feature;

use App\Enums\AudioQuality;
use App\Models\Album;
use App\Models\AlbumTrack;
use App\Models\Artist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicAlbumTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
    }

    private function archive(Album $album, int $quality, string $name, int $bytes = 2097152): void
    {
        $path = 'albums/'.$album->id.'/archive/'.$quality.'/'.$name;
        Storage::disk('public')->put($path, 'zipcontent');
        $album->archives()->create(['quality' => $quality, 'path' => $path, 'size_bytes' => $bytes]);
    }

    private function track(Album $album, string $title, array $qualities = [128, 320], int $position = 0): AlbumTrack
    {
        $track = AlbumTrack::create(['album_id' => $album->id, 'title' => $title, 'position' => $position]);

        foreach ($qualities as $quality) {
            $path = 'albums/'.$album->id.'/tracks/'.$track->id.'/'.$quality.'/'.$title.'.mp3';
            Storage::disk('public')->put($path, 'mp3');
            $track->files()->create(['quality' => $quality, 'path' => $path, 'size_bytes' => 3145728]);
        }

        return $track;
    }

    public function test_index_lists_only_published_albums(): void
    {
        Album::factory()->create(['title' => 'آلبوم منتشرشده']);
        Album::factory()->draft()->create(['title' => 'آلبوم پیش‌نویس']);
        Album::factory()->scheduled()->create(['title' => 'آلبوم زمان‌بندی']);

        $this->get(route('albums.index'))->assertOk()
            ->assertSee('آلبوم منتشرشده')
            ->assertDontSee('آلبوم پیش‌نویس')
            ->assertDontSee('آلبوم زمان‌بندی');
    }

    public function test_index_is_paginated_with_the_shared_style(): void
    {
        Album::factory()->count(25)->create();

        $this->get(route('albums.index'))->assertOk()->assertSee('class="pagination"', false);
    }

    public function test_header_and_footer_link_to_albums(): void
    {
        $this->get('/')->assertOk()->assertSee(route('albums.index'), false);
    }

    public function test_album_page_shows_info_archives_and_every_track_with_its_qualities(): void
    {
        $artist = Artist::factory()->create(['name' => 'خواننده‌ی آلبوم']);
        $album = Album::factory()->create(['title' => 'آلبوم کامل']);
        $album->artists()->attach($artist);
        $this->archive($album, 320, 'Full 320.zip');
        $this->archive($album, 128, 'Full 128.rar');
        $one = $this->track($album, 'ترک اول', [128, 320], 0);
        $two = $this->track($album, 'ترک دوم', [320], 1);

        $response = $this->get(route('albums.show', $album))->assertOk();

        $response->assertSee('آلبوم کامل')
            ->assertSee('خواننده‌ی آلبوم')
            ->assertSee(route('albums.download', [$album, 320]), false)
            ->assertSee(route('albums.download', [$album, 128]), false)
            ->assertSee('ترک اول')
            ->assertSee('ترک دوم')
            ->assertSee(route('albums.tracks.download', [$album, $one, 128]), false)
            ->assertSee(route('albums.tracks.download', [$album, $one, 320]), false)
            ->assertSee(route('albums.tracks.download', [$album, $two, 320]), false)
            ->assertDontSee(route('albums.tracks.download', [$album, $two, 128]), false);
    }

    public function test_unpublished_albums_are_not_found(): void
    {
        $draft = Album::factory()->draft()->create();
        $this->archive($draft, 320, 'x.zip');
        $track = $this->track($draft, 'ت');

        $this->get(route('albums.show', $draft))->assertNotFound();
        $this->get(route('albums.download', [$draft, 320]))->assertNotFound();
        $this->get(route('albums.tracks.download', [$draft, $track, 128]))->assertNotFound();
    }

    public function test_album_download_uses_the_original_file_name_and_missing_quality_is_404(): void
    {
        $album = Album::factory()->create();
        $this->archive($album, 320, 'My Full Album.zip');

        $header = $this->get(route('albums.download', [$album, 320]))->assertOk()->headers->get('content-disposition');
        $this->assertStringContainsString('My Full Album.zip', $header);

        $this->get(route('albums.download', [$album, 128]))->assertNotFound();
        $this->get('/albums/'.$album->slug.'/download/999')->assertNotFound();
    }

    public function test_track_download_uses_the_original_name_and_checks_ownership(): void
    {
        $album = Album::factory()->create();
        $other = Album::factory()->create();
        $track = $this->track($album, 'Song One', [320]);

        $header = $this->get(route('albums.tracks.download', [$album, $track, 320]))->assertOk()->headers->get('content-disposition');
        $this->assertStringContainsString('Song One.mp3', $header);

        // کیفیتی که وجود ندارد، و ترکِ آلبوم دیگر.
        $this->get(route('albums.tracks.download', [$album, $track, 128]))->assertNotFound();
        $this->get(route('albums.tracks.download', [$other, $track, 320]))->assertNotFound();
    }

    public function test_album_page_without_tracks_or_cover_still_renders(): void
    {
        $album = Album::factory()->create();
        $this->archive($album, 128, 'only.zip');

        $this->get(route('albums.show', $album))->assertOk()->assertDontSee(__('site.album.tracks'));
    }

    public function test_quality_label_is_used(): void
    {
        $this->assertSame('۳۲۰', AudioQuality::Kbps320->label());
    }
}
