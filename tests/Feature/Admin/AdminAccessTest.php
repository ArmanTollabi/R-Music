<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Comment;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function userWith(Role $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role->value])->save();

        return $user;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/categories')->assertRedirect(route('login'));
    }

    public function test_regular_user_cannot_enter_the_panel(): void
    {
        $this->actingAs($this->userWith(Role::User));

        $this->get('/admin')->assertForbidden();
        $this->get('/admin/categories')->assertForbidden();
        $this->get('/admin/artists')->assertForbidden();
    }

    public function test_author_is_sent_to_categories_and_cannot_see_stats(): void
    {
        $this->actingAs($this->userWith(Role::Author));

        $this->get('/admin')->assertRedirect(route('admin.categories.index'));
        $this->get('/admin/categories')->assertOk();
        $this->get('/admin/stats')->assertForbidden();
    }

    public function test_creator_is_sent_to_stats(): void
    {
        $this->actingAs($this->userWith(Role::Creator));

        $this->get('/admin')->assertRedirect(route('admin.stats'));
        $this->get('/admin/stats')->assertOk();
    }

    public function test_stats_counts_pending_comments_and_new_songs(): void
    {
        $creator = $this->userWith(Role::Creator);
        $song = Song::factory()->create(['published_at' => now()->subDay()]);
        Song::factory()->create(['published_at' => now()->subDays(30)]);
        Song::factory()->draft()->create();

        Comment::create(['song_id' => $song->id, 'user_id' => $creator->id, 'body' => 'a', 'status' => 'pending']);
        Comment::create(['song_id' => $song->id, 'user_id' => $creator->id, 'body' => 'b', 'status' => 'pending']);
        Comment::create(['song_id' => $song->id, 'user_id' => $creator->id, 'body' => 'c', 'status' => 'approved']);

        $this->actingAs($creator)
            ->get('/admin/stats?range=7')
            ->assertViewHas('stats', function (array $stats) {
                $kpis = collect($stats['kpis'])->keyBy('key');

                return $kpis['pending']['value'] === 2
                    && $kpis['songs']['value'] === 1
                    && $kpis['songs']['total'] === 2;
            });
    }

    public function test_staff_sees_the_panel_link_in_the_site_header(): void
    {
        $this->actingAs($this->userWith(Role::Author))->get('/')->assertSee(route('admin.home'), false);
        $this->actingAs($this->userWith(Role::User))->get('/')->assertDontSee(route('admin.home'), false);
    }
}
