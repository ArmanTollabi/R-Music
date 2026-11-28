<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use App\Services\PlaylistService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DashboardPlaylistTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dashboard.playlists.index'))->assertRedirect(route('login'));
        $this->postJson(route('dashboard.playlists.store'), ['title' => 'الف'])->assertUnauthorized();
    }

    public function test_index_lists_only_own_playlists_and_has_nav_link_and_modal(): void
    {
        $user = User::factory()->create();
        Playlist::factory()->create(['user_id' => $user->id, 'title' => 'پلی‌لیست من']);
        Playlist::factory()->create(['title' => 'پلی‌لیست دیگران']);

        $this->actingAs($user)->get(route('dashboard.playlists.index'))
            ->assertOk()
            ->assertSee('پلی‌لیست من')
            ->assertDontSee('پلی‌لیست دیگران')
            ->assertSee('id="playlist-form-modal"', false)
            ->assertSee(route('dashboard.playlists.index'), false);
    }

    public function test_index_cards_have_no_edit_or_delete_buttons(): void
    {
        $user = User::factory()->create();
        $playlist = Playlist::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->get(route('dashboard.playlists.index'))
            ->assertOk()
            ->assertSee(route('dashboard.playlists.show', $playlist), false)
            ->assertDontSee('data-playlist-delete-form', false)
            ->assertDontSee('data-mode="edit"', false);
    }

    public function test_show_page_has_edit_delete_and_player_only_with_playable_songs(): void
    {
        $user = User::factory()->create();
        $playlist = Playlist::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->get(route('dashboard.playlists.show', $playlist))
            ->assertOk()
            ->assertSee('data-mode="edit"', false)
            ->assertSee('data-playlist-delete-form', false)
            ->assertDontSee('data-playlist-player', false);
    }

    public function test_show_page_has_player_with_playable_songs(): void
    {
        $user = User::factory()->create();
        $playlist = Playlist::factory()->create(['user_id' => $user->id]);
        $song = \App\Models\Song::factory()->create();
        $song->files()->create(['quality' => 320, 'path' => 'songs/'.$song->id.'/320.mp3', 'size_bytes' => 1024]);
        $playlist->songs()->attach($song->id, ['position' => 1]);

        $response = $this->actingAs($user)->get(route('dashboard.playlists.show', $playlist))
            ->assertOk()->assertSee('data-playlist-player', false);

        $this->assertSame([$song->id], array_column($response->viewData('tracks'), 'id'));
    }

    public function test_crop_modal_is_rendered_only_once_on_playlist_pages(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard.playlists.index'))
            ->assertOk()
            ->assertSee('id="image-crop-modal"', false);

        $html = $this->get(route('dashboard.playlists.index'))->getContent();
        $this->assertSame(1, substr_count($html, 'id="image-crop-modal"'));
        $this->assertSame(1, substr_count($html, 'id="playlist-form-modal"'));
    }

    public function test_empty_state_is_shown_without_playlists(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard.playlists.index'))
            ->assertOk()
            ->assertSee(__('site.playlists.empty_title'));
    }

    public function test_store_creates_private_by_default_and_returns_card(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('dashboard.playlists.store'), ['title' => '  رانندگی  ', 'visibility' => 'private'])
            ->assertCreated()
            ->assertJsonPath('playlist.title', 'رانندگی')
            ->assertJsonPath('playlist.visibility', 'private')
            ->assertJsonPath('playlist.songs_count', 0)
            ->assertJsonStructure(['message', 'card', 'playlist' => ['id', 'update_url', 'show_url']]);

        $playlist = Playlist::firstOrFail();
        $this->assertSame($user->id, $playlist->user_id);
    }

    public function test_store_public_with_description_and_cover(): void
    {
        $user = User::factory()->create();
        $token = $this->actingAs($user)
            ->postJson(route('dashboard.avatar.upload'), ['image' => UploadedFile::fake()->image('c.jpg', 300, 300)])
            ->assertOk()->json('token');

        $this->postJson(route('dashboard.playlists.store'), [
            'title' => 'شب‌های تنهایی',
            'description' => 'آرام و غمگین',
            'visibility' => 'public',
            'cover_token' => $token,
        ])->assertCreated()->assertJsonPath('playlist.visibility', 'public');

        $playlist = Playlist::firstOrFail();
        $this->assertTrue($playlist->isPublic());
        $this->assertSame('آرام و غمگین', $playlist->description);
        $this->assertNotNull($playlist->cover_path);
        Storage::disk('public')->assertExists($playlist->cover_path);
    }

    public function test_store_validation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('dashboard.playlists.store'), ['title' => '', 'visibility' => 'private'])
            ->assertUnprocessable()->assertJsonValidationErrors('title');
        $this->postJson(route('dashboard.playlists.store'), ['title' => 'الف', 'visibility' => 'private'])->assertUnprocessable()->assertJsonValidationErrors('title');
        $this->postJson(route('dashboard.playlists.store'), ['title' => str_repeat('ا', 61), 'visibility' => 'private'])->assertUnprocessable();
        $this->postJson(route('dashboard.playlists.store'), ['title' => 'درست', 'visibility' => 'hack'])->assertUnprocessable()->assertJsonValidationErrors('visibility');
        $this->postJson(route('dashboard.playlists.store'), ['title' => 'درست', 'visibility' => 'public', 'description' => str_repeat('ا', 301)])->assertUnprocessable()->assertJsonValidationErrors('description');
        $this->postJson(route('dashboard.playlists.store'), ['title' => 'درست', 'visibility' => 'public', 'cover_token' => 'tmp/999/evil.jpg'])->assertUnprocessable()->assertJsonValidationErrors('cover_token');
        $this->assertDatabaseCount('playlists', 0);
    }

    public function test_store_respects_playlist_limit(): void
    {
        $user = User::factory()->create();
        Playlist::factory()->count(PlaylistService::MAX_PLAYLISTS)->create(['user_id' => $user->id]);

        $this->actingAs($user)->postJson(route('dashboard.playlists.store'), ['title' => 'یکی بیشتر', 'visibility' => 'private'])
            ->assertUnprocessable()->assertJsonValidationErrors('title');
    }

    public function test_show_lists_published_songs_only_and_is_owner_only(): void
    {
        $owner = User::factory()->create();
        $playlist = Playlist::factory()->create(['user_id' => $owner->id]);
        $live = Song::factory()->create(['title' => 'آهنگ زنده']);
        $draft = Song::factory()->draft()->create(['title' => 'آهنگ پیش‌نویس']);
        $playlist->songs()->attach($live->id, ['position' => 1]);
        $playlist->songs()->attach($draft->id, ['position' => 2]);

        $this->actingAs($owner)->get(route('dashboard.playlists.show', $playlist))
            ->assertOk()->assertSee('آهنگ زنده')->assertDontSee('آهنگ پیش‌نویس');

        $this->actingAs(User::factory()->create())->get(route('dashboard.playlists.show', $playlist))->assertForbidden();
    }

    public function test_update_by_owner_and_forbidden_for_others(): void
    {
        $owner = User::factory()->create();
        $playlist = Playlist::factory()->create(['user_id' => $owner->id, 'title' => 'قدیمی']);
        $data = ['title' => 'جدید', 'visibility' => 'public', 'description' => 'توضیح'];

        $this->actingAs(User::factory()->create())->putJson(route('dashboard.playlists.update', $playlist), $data)->assertForbidden();
        $this->assertSame('قدیمی', $playlist->fresh()->title);

        $this->actingAs($owner)->putJson(route('dashboard.playlists.update', $playlist), $data)
            ->assertOk()->assertJsonPath('playlist.title', 'جدید')->assertJsonPath('playlist.visibility', 'public');
        $this->assertTrue($playlist->fresh()->isPublic());
    }

    public function test_update_can_remove_cover(): void
    {
        $owner = User::factory()->create();
        $token = $this->actingAs($owner)
            ->postJson(route('dashboard.avatar.upload'), ['image' => UploadedFile::fake()->image('c.jpg', 300, 300)])->json('token');
        $playlist = app(PlaylistService::class)->create($owner, ['title' => 'با کاور', 'cover_token' => $token]);
        $path = $playlist->cover_path;

        $this->putJson(route('dashboard.playlists.update', $playlist), ['title' => 'با کاور', 'visibility' => 'private', 'remove_cover' => true])->assertOk();

        $this->assertNull($playlist->fresh()->cover_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_destroy_owner_creator_and_others(): void
    {
        $owner = User::factory()->create();
        $mine = Playlist::factory()->create(['user_id' => $owner->id]);
        $creator = User::factory()->create();
        $creator->forceFill(['role' => Role::Creator->value])->save();

        $this->actingAs(User::factory()->create())->deleteJson(route('dashboard.playlists.destroy', $mine))->assertForbidden();
        $this->assertDatabaseCount('playlists', 1);

        $this->actingAs($owner)->deleteJson(route('dashboard.playlists.destroy', $mine))
            ->assertOk()->assertJsonPath('redirect', route('dashboard.playlists.index'));
        $this->assertDatabaseCount('playlists', 0);

        $other = Playlist::factory()->create();
        $this->actingAs($creator)->deleteJson(route('dashboard.playlists.destroy', $other))->assertOk();
        $this->assertDatabaseCount('playlists', 0);
    }

    public function test_non_ajax_destroy_redirects(): void
    {
        $owner = User::factory()->create();
        $playlist = Playlist::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)->delete(route('dashboard.playlists.destroy', $playlist))->assertRedirect(route('dashboard.playlists.index'));
    }

    public function test_remove_song(): void
    {
        $owner = User::factory()->create();
        $playlist = Playlist::factory()->create(['user_id' => $owner->id]);
        [$a, $b] = [Song::factory()->create(), Song::factory()->create()];
        $playlist->songs()->attach($a->id, ['position' => 1]);
        $playlist->songs()->attach($b->id, ['position' => 2]);

        $this->actingAs(User::factory()->create())->deleteJson(route('dashboard.playlists.songs.destroy', [$playlist, $a]))->assertForbidden();
        $this->assertDatabaseCount('playlist_song', 2);

        $this->actingAs($owner)->deleteJson(route('dashboard.playlists.songs.destroy', [$playlist, $a]))
            ->assertOk()->assertJsonPath('count', 1);
        $this->assertSame([$b->id], $playlist->songs()->pluck('songs.id')->all());
    }

    public function test_site_header_menu_links_to_playlists(): void
    {
        $this->actingAs(User::factory()->create())->get(route('home'))
            ->assertOk()->assertSee(route('dashboard.playlists.index'), false);
    }
}
