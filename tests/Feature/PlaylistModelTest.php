<?php

namespace Tests\Feature;

use App\Enums\PlaylistVisibility;
use App\Enums\Role;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PlaylistModelTest extends TestCase
{
    use RefreshDatabase;

    private function creator(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => Role::Creator->value])->save();

        return $user;
    }

    public function test_slug_is_unique_and_binding_uses_slug(): void
    {
        $a = Playlist::factory()->create(['title' => 'رانندگی']);
        $b = Playlist::factory()->create(['title' => 'رانندگی']);

        $this->assertNotSame($a->slug, $b->slug);
        $this->assertSame('slug', $a->getRouteKeyName());
    }

    public function test_default_visibility_is_private_and_casts_to_enum(): void
    {
        $playlist = Playlist::factory()->create();
        $this->assertSame(PlaylistVisibility::Private, $playlist->visibility);
        $this->assertFalse($playlist->isPublic());

        $this->assertTrue(Playlist::factory()->public()->create()->isPublic());
    }

    public function test_visible_to_scope(): void
    {
        $owner = User::factory()->create();
        $public = Playlist::factory()->public()->create();
        $mine = Playlist::factory()->create(['user_id' => $owner->id]);
        $others = Playlist::factory()->create();

        $this->assertEqualsCanonicalizing([$public->id], Playlist::visibleTo(null)->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$public->id, $mine->id], Playlist::visibleTo($owner)->pluck('id')->all());
        $this->assertNotContains($others->id, Playlist::visibleTo($owner)->pluck('id')->all());
    }

    public function test_popular_orders_by_likes_and_newest_by_date(): void
    {
        $quiet = Playlist::factory()->public()->create(['created_at' => now()->subDays(3)]);
        $loved = Playlist::factory()->public()->create(['created_at' => now()->subDays(2)]);
        $fresh = Playlist::factory()->public()->create(['created_at' => now()->subDay()]);
        $loved->likedBy()->attach(User::factory()->count(2)->create());
        $quiet->likedBy()->attach(User::factory()->create());

        $this->assertSame([$loved->id, $quiet->id, $fresh->id], Playlist::publicOnly()->popular()->pluck('id')->all());
        $this->assertSame([$fresh->id, $loved->id, $quiet->id], Playlist::publicOnly()->newest()->pluck('id')->all());
    }

    public function test_songs_keep_position_order_and_count_ignores_unpublished(): void
    {
        $playlist = Playlist::factory()->create();
        $a = Song::factory()->create();
        $b = Song::factory()->create();
        $draft = Song::factory()->draft()->create();
        $playlist->songs()->attach($b->id, ['position' => 2]);
        $playlist->songs()->attach($a->id, ['position' => 1]);
        $playlist->songs()->attach($draft->id, ['position' => 3]);

        $this->assertSame([$a->id, $b->id, $draft->id], $playlist->songs()->pluck('songs.id')->all());
        $this->assertSame(2, Playlist::withSongsCount()->find($playlist->id)->songs_count);
    }

    public function test_deleting_user_or_song_cleans_up(): void
    {
        $playlist = Playlist::factory()->create();
        $song = Song::factory()->create();
        $playlist->songs()->attach($song->id, ['position' => 1]);

        $song->delete();
        $this->assertDatabaseCount('playlist_song', 0);

        $playlist->user->delete();
        $this->assertDatabaseCount('playlists', 0);
    }

    public function test_policy_view(): void
    {
        $owner = User::factory()->create();
        $private = Playlist::factory()->create(['user_id' => $owner->id]);
        $public = Playlist::factory()->public()->create();

        $this->assertTrue(Gate::forUser($owner)->allows('view', $private));
        $this->assertFalse(Gate::forUser(User::factory()->create())->allows('view', $private));
        $this->assertFalse(Gate::forUser($this->creator())->allows('view', $private));
        $this->assertFalse(Gate::forUser(null)->allows('view', $private));
        $this->assertTrue(Gate::forUser(null)->allows('view', $public));
    }

    public function test_policy_update_and_delete(): void
    {
        $owner = User::factory()->create();
        $playlist = Playlist::factory()->public()->create(['user_id' => $owner->id]);
        $other = User::factory()->create();
        $creator = $this->creator();

        $this->assertTrue($owner->can('update', $playlist));
        $this->assertTrue($owner->can('delete', $playlist));
        $this->assertFalse($other->can('update', $playlist));
        $this->assertFalse($other->can('delete', $playlist));
        $this->assertFalse($creator->can('update', $playlist));
        $this->assertTrue($creator->can('delete', $playlist));
    }
}
