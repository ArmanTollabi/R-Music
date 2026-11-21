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
            'status' => 'published',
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

    public function test_a_published_song_needs_at_least_one_audio_file(): void
    {
        $this->actingAs($this->author)
            ->post('/admin/songs', $this->payload(['file_320_token' => null, 'status' => 'published']))
            ->assertSessionHasErrors('audio');

        $this->assertDatabaseCount('songs', 0);
    }

    public function test_a_draft_can_be_saved_without_any_audio_file(): void
    {
        $this->actingAs($this->author)
            ->post('/admin/songs', $this->payload(['file_320_token' => null, 'status' => 'draft']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.songs.index'));

        $song = Song::query()->firstOrFail();

        $this->assertSame(PublicationState::Draft, $song->publicationState());
        $this->assertSame(0, $song->files()->count());
    }

    public function test_a_draft_without_files_cannot_be_published_until_a_file_is_added(): void
    {
        $this->actingAs($this->author)->post('/admin/songs', $this->payload(['file_320_token' => null, 'status' => 'draft']));

        $song = Song::query()->firstOrFail();
        $categories = $song->categories()->pluck('categories.id')->all();

        $this->put(route('admin.songs.update', $song), ['title' => $song->title, 'categories' => $categories, 'status' => 'published'])
            ->assertSessionHasErrors('audio');

        $this->assertNull($song->refresh()->published_at);

        $token = $this->audioToken();

        $this->put(route('admin.songs.update', $song), [
            'title' => $song->title,
            'categories' => $categories,
            'status' => 'published',
            'file_128_token' => $token,
        ])->assertSessionHasNoErrors();

        $this->assertTrue($song->refresh()->isPublished());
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
        $this->actingAs($this->author)->post('/admin/songs', $this->payload(['status' => 'draft']));

        $song = Song::query()->firstOrFail();

        $this->assertNull($song->published_at);
        $this->assertSame(PublicationState::Draft, $song->publicationState());
    }

    /** @return array<string, string> فیلدهای جلالی (وقت تهران) برای «اکنون + چند دقیقه» */
    private function jalaliFields(int $minutesFromNow): array
    {
        $time = Carbon::now(Persian::TIMEZONE)->addMinutes($minutesFromNow);
        [$year, $month, $day] = Persian::jalaliParts($time);

        return [
            'published_at_year' => (string) $year,
            'published_at_month' => (string) $month,
            'published_at_day' => (string) $day,
            'published_at_hour' => (string) (int) $time->format('G'),
            'published_at_minute' => (string) (int) $time->format('i'),
        ];
    }

    public function test_scheduled_time_is_converted_from_tehran_to_utc(): void
    {
        [$year] = Persian::jalaliParts(now());

        $this->actingAs($this->author)->post('/admin/songs', $this->payload([
            'status' => 'scheduled',
            'published_at_year' => (string) ($year + 1),
            'published_at_month' => '1',
            'published_at_day' => '1',
            'published_at_hour' => '12',
            'published_at_minute' => '30',
        ]))->assertSessionHasNoErrors();

        $song = Song::query()->firstOrFail();
        $expected = Carbon::createFromFormat('Y-m-d H:i', Persian::jalaliToDate($year + 1, 1, 1).' 12:30', 'Asia/Tehran')->utc();

        $this->assertTrue($song->published_at->equalTo($expected));
        $this->assertSame('09:00', $song->published_at->utc()->format('H:i'));
        $this->assertSame(PublicationState::Scheduled, $song->publicationState());
        $this->assertSame(0, Song::query()->published()->count());
    }

    public function test_scheduling_in_the_near_future_is_accepted(): void
    {
        $this->actingAs($this->author)
            ->post('/admin/songs', $this->payload(['status' => 'scheduled'] + $this->jalaliFields(10)))
            ->assertSessionHasNoErrors();

        $this->assertSame(PublicationState::Scheduled, Song::query()->firstOrFail()->publicationState());
    }

    public function test_a_past_day_is_rejected(): void
    {
        $time = Carbon::now(Persian::TIMEZONE)->subDay();
        [$year, $month, $day] = Persian::jalaliParts($time);

        $this->actingAs($this->author)->post('/admin/songs', $this->payload([
            'status' => 'scheduled',
            'published_at_year' => (string) $year,
            'published_at_month' => (string) $month,
            'published_at_day' => (string) $day,
            'published_at_hour' => '23',
            'published_at_minute' => '59',
        ]))->assertSessionHasErrors(['published_at' => __('admin.errors.schedule_past')]);

        $this->assertDatabaseCount('songs', 0);
    }

    public function test_a_past_time_today_is_rejected(): void
    {
        $this->actingAs($this->author)
            ->post('/admin/songs', $this->payload(['status' => 'scheduled'] + $this->jalaliFields(-5)))
            ->assertSessionHasErrors('published_at');

        $this->assertDatabaseCount('songs', 0);
    }

    public function test_scheduling_requires_every_date_and_time_part(): void
    {
        $fields = $this->jalaliFields(60);
        unset($fields['published_at_minute']);

        $this->actingAs($this->author)
            ->post('/admin/songs', $this->payload(['status' => 'scheduled'] + $fields))
            ->assertSessionHasErrors('published_at');

        $this->actingAs($this->author)
            ->post('/admin/songs', $this->payload(['status' => 'scheduled']))
            ->assertSessionHasErrors(['published_at' => __('admin.errors.schedule_required')]);
    }

    public function test_invalid_jalali_date_is_rejected(): void
    {
        [$year] = Persian::jalaliParts(now());

        $this->actingAs($this->author)->post('/admin/songs', $this->payload([
            'status' => 'scheduled',
            'published_at_year' => (string) ($year + 1),
            'published_at_month' => '7',
            'published_at_day' => '31',
            'published_at_hour' => '10',
            'published_at_minute' => '0',
        ]))->assertSessionHasErrors('published_at');
    }

    public function test_a_scheduled_song_needs_at_least_one_audio_file(): void
    {
        $this->actingAs($this->author)
            ->post('/admin/songs', $this->payload(['file_320_token' => null, 'status' => 'scheduled'] + $this->jalaliFields(60)))
            ->assertSessionHasErrors('audio');
    }

    public function test_date_fields_are_ignored_unless_the_status_is_scheduled(): void
    {
        $this->actingAs($this->author)
            ->post('/admin/songs', $this->payload(['status' => 'published'] + $this->jalaliFields(600)))
            ->assertSessionHasNoErrors();

        $song = Song::query()->firstOrFail();

        $this->assertSame(PublicationState::Published, $song->publicationState());
        $this->assertTrue($song->published_at->between(now()->subMinute(), now()->addMinute()));

        $this->post('/admin/songs', $this->payload(['title' => 'دوم', 'file_320_token' => null, 'status' => 'draft'] + $this->jalaliFields(600)))
            ->assertSessionHasNoErrors();

        $this->assertNull(Song::query()->where('title', 'دوم')->firstOrFail()->published_at);
    }

    public function test_status_is_required_and_must_be_known(): void
    {
        $this->actingAs($this->author)
            ->post('/admin/songs', $this->payload(['status' => 'nonsense']))
            ->assertSessionHasErrors('status');

        $this->post('/admin/songs', $this->payload(['status' => null]))->assertSessionHasErrors('status');
    }

    public function test_updating_a_published_song_keeps_its_original_publish_date(): void
    {
        $this->actingAs($this->author)->post('/admin/songs', $this->payload());

        $song = Song::query()->firstOrFail();
        $song->forceFill(['published_at' => now()->subDays(5)->startOfSecond()])->save();
        $original = $song->fresh()->published_at;

        $this->put(route('admin.songs.update', $song), [
            'title' => 'ویرایش‌شده',
            'categories' => $song->categories()->pluck('categories.id')->all(),
            'status' => 'published',
        ])->assertSessionHasNoErrors();

        $this->assertTrue($song->fresh()->published_at->equalTo($original));
    }

    public function test_switching_a_scheduled_song_to_published_publishes_it_now(): void
    {
        $this->actingAs($this->author)->post('/admin/songs', $this->payload(['status' => 'scheduled'] + $this->jalaliFields(600)));

        $song = Song::query()->firstOrFail();

        $this->put(route('admin.songs.update', $song), [
            'title' => $song->title,
            'categories' => $song->categories()->pluck('categories.id')->all(),
            'status' => 'published',
        ])->assertSessionHasNoErrors();

        $this->assertTrue($song->fresh()->isPublished());
    }

    public function test_drafts_never_appear_in_the_published_scope(): void
    {
        $this->actingAs($this->author)->post('/admin/songs', $this->payload(['file_320_token' => null, 'status' => 'draft']));
        $this->post('/admin/songs', $this->payload(['title' => 'دوم', 'status' => 'scheduled'] + $this->jalaliFields(600)));

        $this->assertSame(0, Song::query()->published()->count());
    }

    public function test_edit_form_shows_status_select_and_schedule_picker(): void
    {
        $this->actingAs($this->author)->post('/admin/songs', $this->payload(['status' => 'scheduled'] + $this->jalaliFields(600)));

        $this->get(route('admin.songs.edit', Song::query()->firstOrFail()))
            ->assertOk()
            ->assertSee('name="status"', false)
            ->assertSee('data-schedule', false)
            ->assertSee('data-month-lengths', false)
            ->assertSee('value="scheduled" selected', false);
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
            'status' => 'published',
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
            'status' => 'published',
            'remove_file_320' => '1',
        ])->assertSessionHasErrors('audio');

        $this->assertSame(1, $song->files()->count());
    }

    public function test_the_last_file_can_be_removed_when_the_song_becomes_a_draft(): void
    {
        $this->actingAs($this->author)->post('/admin/songs', $this->payload());

        $song = Song::query()->firstOrFail();

        $this->put(route('admin.songs.update', $song), [
            'title' => $song->title,
            'categories' => $song->categories()->pluck('categories.id')->all(),
            'status' => 'draft',
            'remove_file_320' => '1',
        ])->assertSessionHasNoErrors();

        $song->refresh();

        $this->assertSame(0, $song->files()->count());
        $this->assertSame(PublicationState::Draft, $song->publicationState());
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
