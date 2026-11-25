<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Album;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** دکمه‌های ویرایش (نویسنده + سازنده) و حذف (فقط سازنده) در صفحه‌ی عمومی آهنگ، آلبوم، خواننده و دسته‌بندی. */
class AdminActionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function withRole(Role $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role->value])->save();

        return $user;
    }

    /** @return array<string, array{0: string, 1: string, 2: string}> */
    private function pages(): array
    {
        $song = Song::factory()->create();
        $album = Album::factory()->create();
        $artist = Artist::factory()->create();
        $category = Category::factory()->create();

        return [
            'song' => [route('songs.show', $song), route('admin.songs.edit', $song), route('admin.songs.destroy', $song)],
            'album' => [route('albums.show', $album), route('admin.albums.edit', $album), route('admin.albums.destroy', $album)],
            'artist' => [route('artists.show', $artist), route('admin.artists.edit', $artist), route('admin.artists.destroy', $artist)],
            'category' => [route('categories.show', $category), route('admin.categories.edit', $category), route('admin.categories.destroy', $category)],
        ];
    }

    public function test_guest_and_regular_user_see_no_buttons(): void
    {
        foreach ($this->pages() as [$page, $edit, $destroy]) {
            $this->get($page)->assertOk()->assertDontSee($edit, false)->assertDontSee('action="'.$destroy.'"', false);
            $this->actingAs(User::factory()->create())->get($page)->assertOk()->assertDontSee($edit, false)->assertDontSee('action="'.$destroy.'"', false);
            auth()->logout();
        }
    }

    public function test_author_sees_edit_but_not_delete(): void
    {
        $author = $this->withRole(Role::Author);

        foreach ($this->pages() as [$page, $edit, $destroy]) {
            $this->actingAs($author)->get($page)->assertOk()->assertSee($edit, false)->assertDontSee('action="'.$destroy.'"', false);
        }
    }

    public function test_creator_sees_edit_and_delete_with_confirmation(): void
    {
        $creator = $this->withRole(Role::Creator);

        foreach ($this->pages() as [$page, $edit, $destroy]) {
            $this->actingAs($creator)->get($page)->assertOk()
                ->assertSee($edit, false)
                ->assertSee('action="'.$destroy.'"', false)
                ->assertSee('data-confirm', false);
        }
    }
}
