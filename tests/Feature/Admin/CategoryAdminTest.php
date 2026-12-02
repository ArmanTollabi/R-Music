<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryAdminTest extends TestCase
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

    public function test_author_can_create_a_category_and_slug_is_generated(): void
    {
        $this->actingAs($this->userWith(Role::Author));

        $this->post('/admin/categories', ['name' => 'پاپ ایرانی'])
            ->assertRedirect(route('admin.categories.index'));

        $category = Category::query()->where('name', 'پاپ ایرانی')->firstOrFail();

        $this->assertSame('پاپ-ایرانی', $category->slug);
    }

    public function test_regular_user_cannot_create_a_category(): void
    {
        $this->actingAs($this->userWith(Role::User));

        $this->post('/admin/categories', ['name' => 'x'])->assertForbidden();
        $this->assertDatabaseCount('categories', 0);
    }

    public function test_name_is_required(): void
    {
        $this->actingAs($this->userWith(Role::Author));

        $this->post('/admin/categories', ['name' => ''])->assertSessionHasErrors('name');
    }

    public function test_duplicate_slug_is_rejected(): void
    {
        $this->actingAs($this->userWith(Role::Author));
        Category::factory()->create(['name' => 'راک', 'slug' => 'rock']);

        $this->post('/admin/categories', ['name' => 'دیگر', 'slug' => 'rock'])->assertSessionHasErrors('slug');
    }

    public function test_parent_must_be_a_root_category(): void
    {
        $this->actingAs($this->userWith(Role::Author));
        $root = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $root->id]);

        $this->post('/admin/categories', ['name' => 'ok', 'parent_id' => $root->id])->assertSessionHasNoErrors();
        $this->post('/admin/categories', ['name' => 'nope', 'parent_id' => $child->id])->assertSessionHasErrors('parent_id');
    }

    public function test_category_with_children_cannot_become_a_child(): void
    {
        $this->actingAs($this->userWith(Role::Author));
        $parent = Category::factory()->create();
        Category::factory()->create(['parent_id' => $parent->id]);
        $other = Category::factory()->create();

        $this->put(route('admin.categories.update', $parent), ['name' => $parent->name, 'parent_id' => $other->id])
            ->assertSessionHasErrors('parent_id');
    }

    public function test_category_cannot_be_its_own_parent(): void
    {
        $this->actingAs($this->userWith(Role::Author));
        $category = Category::factory()->create();

        $this->put(route('admin.categories.update', $category), ['name' => $category->name, 'parent_id' => $category->id])
            ->assertSessionHasErrors('parent_id');
    }

    public function test_author_can_update_but_not_delete(): void
    {
        $this->actingAs($this->userWith(Role::Author));
        $category = Category::factory()->create(['name' => 'قدیمی']);

        $this->put(route('admin.categories.update', $category), ['name' => 'جدید'])
            ->assertRedirect(route('admin.categories.index'));
        $this->assertSame('جدید', $category->fresh()->name);

        $this->delete(route('admin.categories.destroy', $category->fresh()))->assertForbidden();
        $this->assertModelExists($category);
    }

    public function test_creator_can_delete_and_children_become_roots(): void
    {
        $this->actingAs($this->userWith(Role::Creator));
        $parent = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $parent->id]);

        $this->delete(route('admin.categories.destroy', $parent))
            ->assertRedirect(route('admin.categories.index'));

        $this->assertModelMissing($parent);
        $this->assertNull($child->fresh()->parent_id);
    }
}
