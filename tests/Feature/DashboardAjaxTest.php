<?php

namespace Tests\Feature;

use App\Models\Playlist;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAjaxTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_update_returns_json_for_ajax_requests(): void
    {
        $user = User::factory()->create(['name' => 'قدیمی']);

        $this->actingAs($user)->putJson(route('dashboard.profile.update'), ['name' => 'علی'])
            ->assertOk()
            ->assertJson(['message' => __('site.account.saved'), 'name' => 'علی', 'initial' => 'ع']);

        $this->assertSame('علی', $user->fresh()->name);
    }

    public function test_profile_update_validation_errors_are_json_422(): void
    {
        $user = User::factory()->create(['name' => 'قدیمی']);

        $this->actingAs($user)->putJson(route('dashboard.profile.update'), ['name' => ''])
            ->assertStatus(422)->assertJsonValidationErrors('name');

        $this->assertSame('قدیمی', $user->fresh()->name);
    }

    public function test_profile_form_still_works_without_javascript(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('dashboard.profile.update'), ['name' => 'بدون جاوااسکریپت'])
            ->assertRedirect(route('dashboard.profile'))->assertSessionHas('success');
    }

    public function test_profile_page_marks_the_form_for_ajax(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard.profile'))
            ->assertOk()->assertSee('id="notice-modal"', false)->assertSee('data-profile-form', false)->assertSee('data-profile-status', false);
    }

    public function test_playlist_delete_json_flashes_message_for_the_next_page(): void
    {
        $user = User::factory()->create();
        $playlist = Playlist::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->deleteJson(route('dashboard.playlists.destroy', $playlist))
            ->assertOk()
            ->assertJson(['message' => __('site.playlists.deleted'), 'redirect' => route('dashboard.playlists.index')])
            ->assertSessionHas('success', __('site.playlists.deleted'));

        $this->assertModelMissing($playlist);
    }

    public function test_playlist_delete_by_another_user_is_forbidden(): void
    {
        $playlist = Playlist::factory()->create();

        $this->actingAs(User::factory()->create())->deleteJson(route('dashboard.playlists.destroy', $playlist))->assertForbidden();

        $this->assertModelExists($playlist);
    }
}
