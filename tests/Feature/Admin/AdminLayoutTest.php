<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** ساختار منوی پنل مدیریت (موبایل: دکمه‌ی منو و همه‌ی بخش‌ها داخل یک منوی بازشونده). */
class AdminLayoutTest extends TestCase
{
    use RefreshDatabase;

    private function userWith(Role $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role->value])->save();

        return $user;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_sidebar_has_toggle_and_collapsible_menu_with_every_section(): void
    {
        $response = $this->actingAs($this->userWith(Role::Creator))->get(route('admin.categories.index'))->assertOk();

        $response->assertSee('data-admin-toggle', false)
            ->assertSee('aria-controls="admin-menu"', false)
            ->assertSee('id="admin-menu"', false)
            ->assertSee('data-admin-menu', false);

        foreach (['admin.stats', 'admin.songs.index', 'admin.comments.index', 'admin.users.index', 'admin.categories.index', 'admin.artists.index', 'admin.settings.edit'] as $name) {
            $response->assertSee(route($name), false);
        }
    }

    public function test_nav_links_are_inside_the_collapsible_menu(): void
    {
        $html = $this->actingAs($this->userWith(Role::Author))->get(route('admin.artists.index'))->getContent();

        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_use_internal_errors($previous);
        $xpath = new \DOMXPath($dom);

        $this->assertSame(1, $xpath->query("//*[@data-admin-menu]//nav[contains(@class,'admin__nav')]")->length);
        $this->assertSame(1, $xpath->query("//*[@data-admin-menu]//*[contains(@class,'admin__account')]")->length);
        // دکمه‌ی منو بیرون از بخش بازشونده است تا همیشه دیده شود.
        $this->assertSame(0, $xpath->query("//*[@data-admin-menu]//*[@data-admin-toggle]")->length);
    }

    public function test_author_does_not_see_settings_link(): void
    {
        $this->actingAs($this->userWith(Role::Author))->get(route('admin.artists.index'))
            ->assertDontSee(route('admin.settings.edit'), false);
    }

    public function test_sidebar_shows_pending_comments_badge_only_when_there_are_some(): void
    {
        $author = $this->userWith(Role::Author);

        $this->actingAs($author)->get(route('admin.artists.index'))->assertOk()->assertDontSee('admin__count', false);

        Comment::factory()->count(3)->create();
        Comment::factory()->approved()->count(2)->create();

        $this->actingAs($author)->get(route('admin.artists.index'))
            ->assertOk()
            ->assertSee('class="admin__count"', false)
            ->assertSee('۳', false)
            ->assertSee(__('admin.nav.pending_comments', ['count' => '۳']));
    }

    public function test_badge_is_capped_at_99(): void
    {
        Comment::factory()->count(101)->create();

        $this->actingAs($this->userWith(Role::Author))->get(route('admin.artists.index'))->assertSee('۹۹+', false);
    }
}
