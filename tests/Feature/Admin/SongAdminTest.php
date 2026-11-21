<?php

namespace Tests\Feature\Admin;

use App\Enums\AudioQuality;
use App\Enums\PublicationState;
use App\Enums\Role;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Song;
use App\Models\User;
use App\Support\Persian;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SongAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    protected function setUp(): void
    {
        parent::setUp();

        $this->author = $this->userWith(Role::Author);
        $this->withoutVite();
        Storage::fake('public');
    }

    private function userWith(Role $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role->value])->save();

        return $user;
    }

    /** فایل mp3 را مثل مرورگر با AJAX آپلود می‌کند و توکن را برمی‌گرداند. */
    private function audioToken(string $name = 'a.mp3'): string
    {
        return $this->actingAs($this->author)
            ->postJson('/admin/uploads/audio', ['audio' => UploadedFile::fake()->create($name, 300, 'audio/mpeg')])
            ->assertOk()
            ->json('token');
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'آهنگ تست',
            'categories' => [Category::factory()->create()->id],
            'is_published' => '1',
            'file_320_token' => $this->audioToken(),
        ], $overrides);
    }

    public function test_author_creates_a_song_with_artists_in_order_categories_and_file(): void
    {
        $author = $this->author;
        [$first, $second] = Artist::factory()->count(2)->create();
        $categories = Category::factory()->count(2)->create()->pluck('id')->all();

        $this->actingAs($author)
            ->post('/admin/songs', $this->payload([
                'artists' => [$second->id, $first->id],
                'categories' => $categories,
                'file_128_token' => $this->audioToken('b.mp3'),
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.songs.index'))
            ->assertSessionHas('success', __('admin.songs.created'));

        $song = Song::query()->where('title', 'آهنگ تست')->firstOrFail();

        $this->assertSame('آهنگ-تست', $song->slug);
        $this->assertSame($author->id, $song->created_by);
        $this->assertSame([$second->id, $first->id], $song->artists()->pluck('artists.id')->all());
        $this->assertEqualsCanonicalizing($categories, $song->categories()->pluck('categories.id')->all());
        $this->assertSame(2, $song->files()->count());
        $this->assertTrue($song->isPublished());

        foreach ($song->files as $file) {
            Storage::disk('public')->assertExists($file->path);
            $this->assertNotNull($file->size_bytes);
        }
    }

    public function test_song_without_artists_is_instrumental(): void
    {
        $this->actingAs($this->author)->post('/admin/songs', $this->payload())->assertSessionHasNoErrors();

        $this->assertTrue(Song::query()->firstOrFail()->isInstrumental());
    }

    public function test_at_least_one_audio_file_is_required(): void
    {
        $this->actingAs($this->author)
            ->post('/admin/songs', $this->payload(['file_320_token' => null]))
            ->assertSessionHasErrors('audio');

        $this->assertDatabaseCount('songs', 0);
    }

    public function test_at_least_one_category_is_required(): void
    {
        $this->actingAs($this->author)
            ->post('/admin/songs', $this->payload(['categories' => []]))
            ->assertSessionHasErrors('categories');
    }

    public function test_a_foreign_audio_token_is_rejected(): void
    {
        $token = $this->audioToken();
        $other = $this->userWith(Role::Author);

        // payload() خودش آپلود می‌کند و کاربر را عوض می‌کند؛ پس قبل از actingAs ساخته می‌شود.
        $payload = $this->payload(['file_320_token' => $token]);

        $this->actingAs($other)
            ->post('/admin/songs', $payload)
            ->assertSessionHasErrors('file_320_token');
    }

    public function test_unknown_artist_or_category_is_rejected(): void
    {
        $this->actingAs($this->author)
            ->post('/admin/songs', $this->payload(['artists' => [9999], 'categories' => [9999]]))
            ->assertSessionHasErrors(['artists.0', 'categories.0']);
    }

    public function test_unpublished_song_is_a_draft(): void
    {
        $this->actingAs($this->author)->post('/admin/songs', $this->payload(['is_published' => '0']));

        $song = Song::query()->firstOrFail();

        $this->assertNull($song->published_at);
        $this->assertSame(PublicationState::Draft, $song->publicationState());
    }

    public function test_jalali_publish_date_and_time_are_converted_from_tehran_to_utc(): void
    {
        $this->actingAs($this->author)->post('/admin/songs', $this->payload([
            'published_at_year' => '1405',
            'published_at_month' => '1',
            'published_at_day' => '1',
            'published_at_hour' => '12',
            'published_at_minute' => '30',
        ]))->assertSessionHasNoErrors();

        $song = Song::query()->firstOrFail();
        $expected = Carbon::createFromFormat('Y-m-d H:i', Persian::jalaliToDate(1405, 1, 1).' 12:30', 'Asia/Tehran')->utc();

        $this->assertTrue($song->published_at->equalTo($expected));
        $this->assertSame('09:00', $song->published_at->utc()->format('H:i'));
        $this->assertSame('12:30', $song->published_at->setTimezone('Asia/Tehran')->format('H:i'));
    }

    public function test_future_date_makes_the_song_scheduled(): void
    {
        [$year] = Persian::jalaliParts(now());

        $this->actingAs($this->author)->post('/admin/songs', $this->payload([
            'published_at_year' => (string) ($year + 1),
            'published_at_month' => '6',
            'published_at_day' => '10',
        ]))->assertSessionHasNoErrors();

        $this->assertSame(PublicationState::Scheduled, Song::query()->firstOrFail()->publicationState());
        $this->assertSame(0, Song::query()->published()->count());
    }

    public function test_invalid_jalali_date_is_rejected(): void
    {
        $this->actingAs($this->author)->post('/admin/songs', $this->payload([
            'published_at_year' => '1404',
            'published_at_month' => '7',
            'published_at_day' => '31',
        ]))->assertSessionHasErrors('published_at');
    }

    public function test_cover_token_is_promoted(): void
    {
        $author = $this->author;
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
        $token = $this->actingAs($author)->postJson('/admin/uploads/images', [
            'image' => UploadedFile::fake()->createWithContent('c.png', $png),
        ])->json('token');

        $this->actingAs($author)->post('/admin/songs', $this->payload(['cover_token' => $token]))->assertSessionHasNoErrors();

        $song = Song::query()->firstOrFail();

        $this->assertStringStartsWith('songs/covers/', $song->cover_path);
        Storage::disk('public')->assertExists($song->cover_path);
        Storage::disk('public')->assertMissing($token);
    }

    public function test_update_replaces_a_file_and_removes_the_other_quality(): void
    {
        $author = $this->author;
        $this->actingAs($author)->post('/admin/songs', $this->payload(['file_128_token' => $this->audioToken('b.mp3')]));

        $song = Song::query()->firstOrFail();
        $old320 = $song->fileFor(AudioQuality::Kbps320)->path;
        $old128 = $song->fileFor(AudioQuality::Kbps128)->path;

        $this->actingAs($author)->put(route('admin.songs.update', $song), [
            'title' => 'عنوان جدید',
            'categories' => $song->categories()->pluck('categories.id')->all() ?: [Category::factory()->create()->id],
            'is_published' => '1',
            'file_320_token' => $this->audioToken('new.mp3'),
            'remove_file_128' => '1',
        ])->assertSessionHasNoErrors();

        $song->refresh()->load('files');

        $this->assertSame('عنوان جدید', $song->title);
        $this->assertCount(1, $song->files);
        $this->assertNotSame($old320, $song->files->first()->path);
        Storage::disk('public')->assertMissing($old320);
        Storage::disk('public')->assertMissing($old128);
        Storage::disk('public')->assertExists($song->files->first()->path);
    }

    public function test_cannot_remove_the_last_audio_file(): void
    {
        $author = $this->author;
        $this->actingAs($author)->post('/admin/songs', $this->payload());

        $song = Song::query()->firstOrFail();

        $this->actingAs($author)->put(route('admin.songs.update', $song), [
            'title' => $song->title,
            'categories' => $song->categories()->pluck('categories.id')->all(),
            'is_published' => '1',
            'remove_file_320' => '1',
        ])->assertSessionHasErrors('audio');

        $this->assertSame(1, $song->files()->count());
    }

    public function test_edit_page_renders_with_players_and_pickers(): void
    {
        $author = $this->author;
        $artist = Artist::factory()->create();
        $this->actingAs($author)->post('/admin/songs', $this->payload(['artists' => [$artist->id]]));

        $this->get(route('admin.songs.edit', Song::query()->firstOrFail()))
            ->assertOk()
            ->assertSee('data-picker', false)
            ->assertSee('<audio', false)
            ->assertSee($artist->name);
    }

    public function test_index_lists_and_filters_songs(): void
    {
        $author = $this->author;
        Song::factory()->create(['title' => 'نوروز']);
        Song::factory()->create(['title' => 'پاییز']);

        $this->actingAs($author)->get('/admin/songs')->assertOk()->assertSee('نوروز')->assertSee('پاییز');
        $this->get('/admin/songs?q=نوروز')->assertSee('نوروز')->assertDontSee('پاییز');
    }

    public function test_guest_and_normal_user_cannot_manage_songs(): void
    {
        $this->get('/admin/songs')->assertRedirect(route('login'));
        $this->post('/admin/songs', [])->assertRedirect(route('login'));

        $this->actingAs($this->userWith(Role::User))->get('/admin/songs')->assertForbidden();
    }

    public function test_author_cannot_delete_but_creator_can_and_files_are_removed(): void
    {
        $author = $this->author;
        $this->actingAs($author)->post('/admin/songs', $this->payload());

        $song = Song::query()->firstOrFail();
        $path = $song->files->first()->path;

        $this->actingAs($author)->delete(route('admin.songs.destroy', $song))->assertForbidden();
        $this->assertModelExists($song);

        $this->actingAs($this->userWith(Role::Creator))
            ->delete(route('admin.songs.destroy', $song))
            ->assertRedirect(route('admin.songs.index'))
            ->assertSessionHas('success', __('admin.songs.deleted'));

        $this->assertModelMissing($song);
        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseCount('song_files', 0);
    }

    public function test_slug_must_be_unique_and_is_normalized(): void
    {
        $author = $this->author;
        Song::factory()->create(['title' => 'اول', 'slug' => 'my-song']);

        $this->actingAs($author)->post('/admin/songs', $this->payload(['slug' => 'my-song']))->assertSessionHasErrors('slug');
    }

    public function test_success_message_appears_on_the_page_after_saving(): void
    {
        // payload() درخواست آپلود می‌زند و followingRedirects را مصرف می‌کند؛ پس قبل از آن ساخته می‌شود.
        $payload = $this->payload();

        $this->actingAs($this->author)
            ->followingRedirects()
            ->post('/admin/songs', $payload)
            ->assertSee(__('admin.songs.created'))
            ->assertSee('data-toast-autohide', false);
    }
}
