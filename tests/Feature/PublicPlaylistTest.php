<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPlaylistTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function playlistWithSong(array $attributes = [], ?Song $song = null): Playlist
    {
        $playlist = Playlist::factory()->public()->create($attributes);
        $playlist->songs()->attach(($song ?? Song::factory()->create())->id, ['position' => 1]);

        return $playlist;
    }

    public function test_index_lists_only_public_playlists_with_published_songs(): void
    {
        $this->playlistWithSong(['title' => 'عمومی با آهنگ']);
        Playlist::factory()->public()->create(['title' => 'عمومی خالی']);
        $private = Playlist::factory()->create(['title' => 'خصوصی با آهنگ']);
        $private->songs()->attach(Song::factory()->create()->id, ['position' => 1]);
        $draftOnly = Playlist::factory()->public()->create(['title' => 'فقط پیش‌نویس']);
        $draftOnly->songs()->attach(Song::factory()->draft()->create()->id, ['position' => 1]);

        $this->get(route('playlists.index'))
            ->assertOk()
            ->assertSee('عمومی با آهنگ')
            ->assertDontSee('عمومی خالی')
            ->assertDontSee('خصوصی با آهنگ')
            ->assertDontSee('فقط پیش‌نویس');
    }

    public function test_index_sorting_newest_and_popular(): void
    {
        $old = $this->playlistWithSong(['title' => 'قدیمی محبوب', 'created_at' => now()->subDays(5)]);
        $new = $this->playlistWithSong(['title' => 'جدید بی‌پسند', 'created_at' => now()->subDay()]);
        $old->likedBy()->attach(User::factory()->count(2)->create());

        $newest = $this->get(route('playlists.index'))->assertOk()->getContent();
        $this->assertLessThan(strpos($newest, 'قدیمی محبوب'), strpos($newest, 'جدید بی‌پسند'));

        $popular = $this->get(route('playlists.index', ['sort' => 'popular']))->assertOk()->getContent();
        $this->assertLessThan(strpos($popular, 'جدید بی‌پسند'), strpos($popular, 'قدیمی محبوب'));

        $this->get(route('playlists.index', ['sort' => 'hack']))->assertOk(); // مقدار نامعتبر = جدیدترین
        $this->assertNotNull($new);
    }

    public function test_index_is_paginated(): void
    {
        foreach (range(1, 13) as $i) {
            $this->playlistWithSong();
        }

        $this->get(route('playlists.index'))->assertOk()->assertSee('page=2', false);
        $this->get(route('playlists.index', ['page' => 2]))->assertOk();
    }

    public function test_show_public_playlist_lists_published_songs_in_order(): void
    {
        $playlist = Playlist::factory()->public()->create(['title' => 'رانندگی', 'description' => 'برای جاده']);
        $first = Song::factory()->create(['title' => 'آهنگ اول']);
        $second = Song::factory()->create(['title' => 'آهنگ دوم']);
        $draft = Song::factory()->draft()->create(['title' => 'آهنگ مخفی']);
        $playlist->songs()->attach($second->id, ['position' => 2]);
        $playlist->songs()->attach($first->id, ['position' => 1]);
        $playlist->songs()->attach($draft->id, ['position' => 3]);

        $html = $this->get(route('playlists.show', $playlist))
            ->assertOk()
            ->assertSee('رانندگی')
            ->assertSee('برای جاده')
            ->assertSee($playlist->user->name)
            ->assertDontSee('آهنگ مخفی')
            ->getContent();

        $this->assertLessThan(strpos($html, 'آهنگ دوم'), strpos($html, 'آهنگ اول'));
    }

    public function test_private_playlist_is_404_for_everyone_but_owner(): void
    {
        $owner = User::factory()->create();
        $playlist = Playlist::factory()->create(['user_id' => $owner->id, 'title' => 'محرمانه']);
        $creator = User::factory()->create();
        $creator->forceFill(['role' => Role::Creator->value])->save();

        $this->get(route('playlists.show', $playlist))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('playlists.show', $playlist))->assertNotFound();
        $this->actingAs($creator)->get(route('playlists.show', $playlist))->assertNotFound();
        $this->actingAs($owner)->get(route('playlists.show', $playlist))->assertOk()->assertSee('محرمانه')->assertSee(__('enums.playlist_visibility.private'));
    }

    public function test_owner_sees_manage_link_creator_sees_delete_others_nothing(): void
    {
        $owner = User::factory()->create();
        $playlist = $this->playlistWithSong(['user_id' => $owner->id]);
        $creator = User::factory()->create();
        $creator->forceFill(['role' => Role::Creator->value])->save();
        $manage = 'href="'.route('dashboard.playlists.show', $playlist).'"';
        $destroy = 'action="'.route('dashboard.playlists.destroy', $playlist).'"';

        $this->actingAs($owner)->get(route('playlists.show', $playlist))->assertSee($manage, false)->assertDontSee($destroy, false);
        $this->actingAs($creator)->get(route('playlists.show', $playlist))->assertSee($destroy, false)->assertSee('data-confirm', false)->assertDontSee($manage, false);
        $this->actingAs(User::factory()->create())->get(route('playlists.show', $playlist))->assertDontSee($manage, false)->assertDontSee($destroy, false);
    }

    public function test_home_shows_playlists_carousel_with_view_all(): void
    {
        $this->playlistWithSong(['title' => 'پلی‌لیست صفحه اصلی']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(__('site.playlists.home_title'))
            ->assertSee('پلی‌لیست صفحه اصلی')
            ->assertSee('href="'.route('playlists.index').'"', false);
    }

    public function test_home_hides_section_without_public_playlists(): void
    {
        Playlist::factory()->create(); // خصوصی
        Playlist::factory()->public()->create(); // خالی

        $this->get(route('home'))->assertOk()->assertDontSee('sec-playlists', false);
    }

    public function test_header_and_footer_link_to_playlists(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertGreaterThanOrEqual(2, substr_count($html, 'href="'.route('playlists.index').'"'));
    }
}
