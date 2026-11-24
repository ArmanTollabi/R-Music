<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Album;
use App\Models\AlbumTrack;
use App\Models\Artist;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AlbumAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');

        $this->author = $this->userWith(Role::Author);
    }

    private function userWith(Role $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role->value])->save();

        return $user;
    }

    /** یک فایل موقت (مثل خروجی آپلود ایجکسی) می‌سازد و توکنش را برمی‌گرداند. */
    private function temp(string $name, string $content = 'x', ?User $user = null): string
    {
        $path = 'tmp/'.($user ?? $this->author)->id.'/'.substr(md5($name.$content.microtime()), 0, 8).'__'.$name;
        Storage::disk('public')->put($path, $content);

        return $path;
    }

    private function zip(string $name = 'Album.zip'): string
    {
        return $this->temp($name, "PK\x03\x04zipdata");
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'آلبوم آزمایشی',
            'status' => 'published',
            'archive_320_token' => $this->zip('Full 320.zip'),
        ], $overrides);
    }

    private function createAlbum(array $overrides = []): Album
    {
        $this->actingAs($this->author)->post(route('admin.albums.store'), $this->payload($overrides))->assertSessionHasNoErrors();

        return Album::query()->latest('id')->firstOrFail();
    }

    public function test_access_rules(): void
    {
        $this->get(route('admin.albums.index'))->assertRedirect(route('login'));
        $this->actingAs($this->userWith(Role::User))->get(route('admin.albums.index'))->assertForbidden();
        $this->actingAs($this->author)->get(route('admin.albums.index'))->assertOk()->assertSee(__('admin.albums.create'));
        $this->actingAs($this->author)->get(route('admin.albums.create'))->assertOk()
            ->assertSee(__('admin.albums.track_add'))
            ->assertSee('data-archive-upload', false)
            ->assertSee('data-track-template', false);
    }

    public function test_creating_an_album_with_archives_tracks_artist_category_and_original_names(): void
    {
        $artist = Artist::factory()->create();
        $category = Category::factory()->create();

        $this->actingAs($this->author)->post(route('admin.albums.store'), [
            'title' => 'آلبوم کامل',
            'status' => 'published',
            'artists' => [$artist->id],
            'categories' => [$category->id],
            'archive_128_token' => $this->zip('Full 128.zip'),
            'archive_320_token' => $this->temp('Full 320.rar', "Rar!\x1A\x07\x00x"),
            'tracks' => [
                0 => ['title' => 'ترک اول', 'file_128_token' => $this->temp('one-128.mp3'), 'file_320_token' => $this->temp('one-320.mp3')],
                1 => ['title' => 'ترک دوم', 'file_320_token' => $this->temp('two-320.mp3')],
            ],
        ])->assertRedirect(route('admin.albums.index'));

        $album = Album::query()->with(['archives', 'tracks.files', 'artists', 'categories'])->firstOrFail();

        $this->assertTrue($album->isPublished());
        $this->assertSame([$artist->id], $album->artists->pluck('id')->all());
        $this->assertSame([$category->id], $album->categories->pluck('id')->all());
        $this->assertSame(['Full 320.rar', 'Full 128.zip'], $album->archives->map(fn ($a) => basename($a->path))->all());
        $this->assertSame(['ترک اول', 'ترک دوم'], $album->tracks->pluck('title')->all());
        $this->assertSame([0, 1], $album->tracks->pluck('position')->all());
        $this->assertCount(2, $album->tracks[0]->files);
        $this->assertCount(1, $album->tracks[1]->files);

        foreach ($album->archives as $archive) {
            Storage::disk('public')->assertExists($archive->path);
            $this->assertNotNull($archive->size_bytes);
        }

        Storage::disk('public')->assertExists('albums/'.$album->id.'/tracks/'.$album->tracks[0]->id.'/128/one-128.mp3');
    }

    public function test_every_track_needs_a_title_and_at_least_one_file(): void
    {
        $this->actingAs($this->author)->post(route('admin.albums.store'), $this->payload([
            'tracks' => [
                0 => ['title' => 'بدون فایل'],
                1 => ['title' => '', 'file_128_token' => $this->temp('x.mp3')],
            ],
        ]))->assertSessionHasErrors(['tracks.0.files', 'tracks.1.title']);

        $this->assertDatabaseCount('albums', 0);
    }

    public function test_published_album_needs_an_archive_or_a_track_but_a_draft_does_not(): void
    {
        $this->actingAs($this->author)->post(route('admin.albums.store'), ['title' => 'خالی', 'status' => 'published'])
            ->assertSessionHasErrors('archive');

        $this->actingAs($this->author)->post(route('admin.albums.store'), ['title' => 'خالی', 'status' => 'draft'])
            ->assertSessionHasNoErrors();

        $this->assertSame('draft', Album::firstOrFail()->publicationState()->value);
    }

    public function test_an_album_with_only_single_tracks_can_be_published(): void
    {
        $this->actingAs($this->author)->post(route('admin.albums.store'), [
            'title' => 'فقط ترک',
            'status' => 'published',
            'tracks' => [0 => ['title' => 'تک', 'file_128_token' => $this->temp('a.mp3')]],
        ])->assertSessionHasNoErrors();
    }

    public function test_archive_tokens_must_be_zip_or_rar_and_track_tokens_must_be_mp3(): void
    {
        $this->actingAs($this->author)->post(route('admin.albums.store'), $this->payload([
            'archive_320_token' => $this->temp('song.mp3'),
        ]))->assertSessionHasErrors('archive_320_token');

        $this->actingAs($this->author)->post(route('admin.albums.store'), $this->payload([
            'tracks' => [0 => ['title' => 'x', 'file_128_token' => $this->zip('inside.zip')]],
        ]))->assertSessionHasErrors('tracks.0.file_128_token');
    }

    public function test_someone_elses_temporary_file_cannot_be_used(): void
    {
        $other = $this->userWith(Role::Author);

        $this->actingAs($this->author)->post(route('admin.albums.store'), $this->payload([
            'archive_320_token' => $this->temp('stolen.zip', "PK\x03\x04", $other),
        ]))->assertSessionHasErrors('archive_320_token');
    }

    public function test_update_keeps_existing_tracks_reorders_removes_and_adds(): void
    {
        $album = $this->createAlbum(['tracks' => [
            0 => ['title' => 'الف', 'file_128_token' => $this->temp('a.mp3')],
            1 => ['title' => 'ب', 'file_320_token' => $this->temp('b.mp3')],
        ]]);
        [$a, $b] = $album->tracks()->get()->all();
        $bPath = $b->files()->first()->path;

        $this->actingAs($this->author)->put(route('admin.albums.update', $album), [
            'title' => 'آلبوم ویرایش‌شده',
            'status' => 'published',
            'tracks' => [
                // ب اول می‌آید (ترتیب جدید) و الف از فرم برداشته شده (حذف)؛ پ تازه است.
                5 => ['id' => $b->id, 'title' => 'ب (ویرایش)'],
                6 => ['title' => 'پ', 'file_128_token' => $this->temp('p.mp3')],
            ],
        ])->assertSessionHasNoErrors();

        $album->refresh()->load('tracks.files');

        $this->assertSame(['ب (ویرایش)', 'پ'], $album->tracks->pluck('title')->all());
        $this->assertSame($b->id, $album->tracks[0]->id);
        $this->assertDatabaseMissing('album_tracks', ['id' => $a->id]);
        Storage::disk('public')->assertExists($bPath);
        Storage::disk('public')->assertMissing('albums/'.$album->id.'/tracks/'.$a->id.'/128/a.mp3');
    }

    public function test_removing_the_only_file_of_a_track_is_rejected_but_removing_one_of_two_is_fine(): void
    {
        $album = $this->createAlbum(['tracks' => [0 => ['title' => 'دو کیفیتی', 'file_128_token' => $this->temp('a.mp3'), 'file_320_token' => $this->temp('b.mp3')]]]);
        $track = $album->tracks()->firstOrFail();

        $this->actingAs($this->author)->put(route('admin.albums.update', $album), [
            'title' => $album->title, 'status' => 'published',
            'tracks' => [0 => ['id' => $track->id, 'title' => 'دو کیفیتی', 'remove_file_128' => '1']],
        ])->assertSessionHasNoErrors();
        $this->assertCount(1, $track->fresh()->files);

        $this->actingAs($this->author)->put(route('admin.albums.update', $album), [
            'title' => $album->title, 'status' => 'published',
            'tracks' => [0 => ['id' => $track->id, 'title' => 'دو کیفیتی', 'remove_file_320' => '1']],
        ])->assertSessionHasErrors('tracks.0.files');
    }

    public function test_replacing_and_removing_archives(): void
    {
        $album = $this->createAlbum(['archive_128_token' => $this->zip('old 128.zip')]);
        $old = $album->archiveFor(\App\Enums\AudioQuality::Kbps128) ?? $album->archives()->where('quality', 128)->first();

        $this->actingAs($this->author)->put(route('admin.albums.update', $album), [
            'title' => $album->title, 'status' => 'published',
            'archive_128_token' => $this->zip('new 128.zip'),
            'remove_archive_320' => '1',
        ])->assertSessionHasNoErrors();

        $album->refresh()->load('archives');

        $this->assertCount(1, $album->archives);
        $this->assertSame('new 128.zip', basename($album->archives->first()->path));
        Storage::disk('public')->assertMissing($old->path);
    }

    public function test_a_track_id_from_another_album_is_rejected(): void
    {
        $other = Album::factory()->create();
        $foreign = AlbumTrack::create(['album_id' => $other->id, 'title' => 'بیگانه', 'position' => 0]);

        $this->actingAs($this->author)->post(route('admin.albums.store'), $this->payload([
            'tracks' => [0 => ['id' => $foreign->id, 'title' => 'x', 'file_128_token' => $this->temp('a.mp3')]],
        ]))->assertSessionHasErrors('tracks.0.id');
    }

    public function test_only_the_creator_can_delete_and_files_are_removed(): void
    {
        $album = $this->createAlbum(['tracks' => [0 => ['title' => 'x', 'file_128_token' => $this->temp('a.mp3')]]]);

        $this->actingAs($this->author)->delete(route('admin.albums.destroy', $album))->assertForbidden();
        $this->assertDatabaseHas('albums', ['id' => $album->id]);

        $this->actingAs($this->userWith(Role::Creator))->delete(route('admin.albums.destroy', $album))->assertRedirect(route('admin.albums.index'));

        $this->assertDatabaseMissing('albums', ['id' => $album->id]);
        $this->assertDatabaseCount('album_tracks', 0);
        $this->assertSame([], Storage::disk('public')->allFiles('albums/'.$album->id));
    }

    public function test_edit_form_shows_saved_tracks_and_old_input_survives_a_validation_error(): void
    {
        $album = $this->createAlbum(['tracks' => [0 => ['title' => 'ترک ذخیره‌شده', 'file_128_token' => $this->temp('saved.mp3')]]]);

        $this->actingAs($this->author)->get(route('admin.albums.edit', $album))->assertOk()
            ->assertSee('ترک ذخیره‌شده')
            ->assertSee('name="tracks[0][title]"', false)
            ->assertSee('saved.mp3');

        $this->actingAs($this->author)->from(route('admin.albums.edit', $album))->put(route('admin.albums.update', $album), [
            'title' => '', 'status' => 'published',
            'tracks' => [3 => ['title' => 'ترک موقت', 'file_128_token' => $this->temp('keep.mp3')]],
        ])->assertSessionHasErrors('title');

        $this->actingAs($this->author)->get(route('admin.albums.edit', $album))->assertOk()
            ->assertSee('ترک موقت')
            ->assertSee('name="tracks[3][title]"', false);
    }

    public function test_index_lists_albums_with_search(): void
    {
        Album::factory()->create(['title' => 'نیلوفر آبی']);
        Album::factory()->create(['title' => 'گل سرخ']);

        $this->actingAs($this->author)->get(route('admin.albums.index', ['q' => 'نیلوفر']))->assertOk()
            ->assertSee('نیلوفر آبی')->assertDontSee('گل سرخ');
    }
}
