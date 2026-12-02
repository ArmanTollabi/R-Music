<?php

namespace Tests\Feature;

use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlaylistLikeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function publicPlaylist(): Playlist
    {
        $playlist = Playlist::factory()->public()->create();
        $playlist->songs()->attach(Song::factory()->create()->id, ['position' => 1]);

        return $playlist;
    }

    public function test_guest_cannot_like(): void
    {
        $playlist = $this->publicPlaylist();

        $this->postJson(route('playlists.like', $playlist))->assertUnauthorized();
        $this->deleteJson(route('playlists.unlike', $playlist))->assertUnauthorized();
    }

    public function test_like_and_unlike_return_count(): void
    {
        $playlist = $this->publicPlaylist();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('playlists.like', $playlist))
            ->assertOk()->assertJsonPath('liked', true)->assertJsonPath('count', 1);
        // دوباره پسند کردن چیزی را دوبرابر نمی‌کند.
        $this->postJson(route('playlists.like', $playlist))->assertOk()->assertJsonPath('count', 1);
        $this->assertDatabaseCount('playlist_likes', 1);

        $this->deleteJson(route('playlists.unlike', $playlist))
            ->assertOk()->assertJsonPath('liked', false)->assertJsonPath('count', 0);
        $this->assertDatabaseCount('playlist_likes', 0);
    }

    public function test_cannot_like_private_playlist_even_as_owner_or_stranger(): void
    {
        $owner = User::factory()->create();
        $private = Playlist::factory()->create(['user_id' => $owner->id]);

        $this->actingAs(User::factory()->create())->postJson(route('playlists.like', $private))->assertNotFound();
        $this->actingAs($owner)->postJson(route('playlists.like', $private))->assertNotFound();
        $this->assertDatabaseCount('playlist_likes', 0);
    }

    public function test_unlike_still_works_after_playlist_became_private(): void
    {
        $playlist = $this->publicPlaylist();
        $user = User::factory()->create();
        $playlist->likedBy()->attach($user);
        $playlist->update(['visibility' => 'private']);

        $this->actingAs($user)->deleteJson(route('playlists.unlike', $playlist))->assertOk()->assertJsonPath('count', 0);
    }

    public function test_page_shows_like_button_state_and_count(): void
    {
        $playlist = $this->publicPlaylist();
        $user = User::factory()->create();

        $this->get(route('playlists.show', $playlist))->assertOk()->assertSee(__('site.like.login'));

        $this->actingAs($user)->get(route('playlists.show', $playlist))
            ->assertOk()->assertSee('data-like-form', false)->assertSee('data-liked="0"', false);

        $playlist->likedBy()->attach($user);
        $this->get(route('playlists.show', $playlist))->assertSee('data-liked="1"', false);
    }

    public function test_private_playlist_page_has_no_like_or_comments(): void
    {
        $owner = User::factory()->create();
        $private = Playlist::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)->get(route('playlists.show', $private))
            ->assertOk()->assertDontSee('data-like-form', false)->assertDontSee('id="comments"', false);
    }

    public function test_deleting_user_removes_their_playlist_likes(): void
    {
        $playlist = $this->publicPlaylist();
        $user = User::factory()->create();
        $playlist->likedBy()->attach($user);

        $user->delete();

        $this->assertDatabaseCount('playlist_likes', 0);
    }
}
