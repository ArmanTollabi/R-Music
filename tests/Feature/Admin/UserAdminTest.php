<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Comment;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserAdminTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
    }

    private function userWith(Role $role, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->forceFill(['role' => $role->value])->save();

        return $user;
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'کاربر تازه',
            'email' => 'new@example.com',
            'role' => 'user',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ], $overrides);
    }

    public function test_guest_and_normal_user_cannot_see_the_users_page(): void
    {
        $this->get('/admin/users')->assertRedirect(route('login'));

        $this->actingAs($this->userWith(Role::User))->get('/admin/users')->assertForbidden();
    }

    public function test_author_sees_the_list_without_any_management_controls(): void
    {
        $other = $this->userWith(Role::User, ['name' => 'یک کاربر']);

        $this->actingAs($this->userWith(Role::Author))
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('یک کاربر')
            ->assertDontSee(route('admin.users.create'), false)
            ->assertDontSee(route('admin.users.edit', $other), false)
            ->assertDontSee('value="DELETE"', false);
    }

    public function test_author_cannot_create_edit_or_delete_users(): void
    {
        $author = $this->userWith(Role::Author);
        $target = $this->userWith(Role::User);

        $this->actingAs($author);

        $this->get('/admin/users/create')->assertForbidden();
        $this->post('/admin/users', $this->payload())->assertForbidden();
        $this->get(route('admin.users.edit', $target))->assertForbidden();
        $this->put(route('admin.users.update', $target), $this->payload(['role' => 'creator']))->assertForbidden();
        $this->delete(route('admin.users.destroy', $target))->assertForbidden();

        $this->assertModelExists($target);
        $this->assertSame(Role::User, $target->fresh()->role);
        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    }

    public function test_creator_sees_controls_and_can_filter_and_search(): void
    {
        $creator = $this->userWith(Role::Creator);
        $this->userWith(Role::Author, ['name' => 'نویسنده یکتا']);
        $this->userWith(Role::User, ['name' => 'کاربر ساده']);

        $this->actingAs($creator)->get('/admin/users')->assertOk()->assertSee(route('admin.users.create'), false);

        $this->get('/admin/users?role=author')->assertSee('نویسنده یکتا')->assertDontSee('کاربر ساده');
        $this->get('/admin/users?q=ساده')->assertSee('کاربر ساده')->assertDontSee('نویسنده یکتا');
        $this->get('/admin/users?role=nonsense')->assertOk()->assertSee('کاربر ساده');
    }

    public function test_creator_creates_a_user_with_a_role_and_a_hashed_password(): void
    {
        $this->actingAs($this->userWith(Role::Creator))
            ->post('/admin/users', $this->payload(['role' => 'author', 'email' => '  New@Example.COM ']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', __('admin.users.created'));

        $user = User::query()->where('email', 'new@example.com')->firstOrFail();

        $this->assertSame(Role::Author, $user->role);
        $this->assertTrue(Hash::check('Secret123', $user->password));
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_create_validation(): void
    {
        $this->userWith(Role::User, ['email' => 'taken@example.com']);
        $this->actingAs($this->userWith(Role::Creator));

        $this->post('/admin/users', $this->payload(['password' => null, 'password_confirmation' => null]))->assertSessionHasErrors('password');
        $this->post('/admin/users', $this->payload(['password' => 'short1', 'password_confirmation' => 'short1']))->assertSessionHasErrors('password');
        $this->post('/admin/users', $this->payload(['password_confirmation' => 'different']))->assertSessionHasErrors('password');
        $this->post('/admin/users', $this->payload(['email' => 'taken@example.com']))->assertSessionHasErrors('email');
        $this->post('/admin/users', $this->payload(['email' => 'not-an-email']))->assertSessionHasErrors('email');
        $this->post('/admin/users', $this->payload(['role' => 'god']))->assertSessionHasErrors('role');
        $this->post('/admin/users', $this->payload(['name' => '']))->assertSessionHasErrors('name');
    }

    public function test_creator_edits_name_email_and_role_of_another_user(): void
    {
        $target = $this->userWith(Role::User, ['password' => Hash::make('OldPass123')]);
        $oldHash = $target->password;

        $this->actingAs($this->userWith(Role::Creator))
            ->put(route('admin.users.update', $target), [
                'name' => 'نام جدید',
                'email' => 'changed@example.com',
                'role' => 'author',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.users.index'));

        $target->refresh();

        $this->assertSame('نام جدید', $target->name);
        $this->assertSame('changed@example.com', $target->email);
        $this->assertSame(Role::Author, $target->role);
        $this->assertSame($oldHash, $target->password);
    }

    public function test_creator_can_set_a_new_password(): void
    {
        $target = $this->userWith(Role::User);

        $this->actingAs($this->userWith(Role::Creator))
            ->put(route('admin.users.update', $target), $this->payload(['email' => $target->email, 'password' => 'NewPass456', 'password_confirmation' => 'NewPass456']))
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('NewPass456', $target->fresh()->password));
    }

    public function test_email_must_stay_unique_but_can_be_kept(): void
    {
        $other = $this->userWith(Role::User);
        $target = $this->userWith(Role::User);

        $this->actingAs($this->userWith(Role::Creator));

        $this->put(route('admin.users.update', $target), $this->payload(['email' => $other->email, 'password' => null, 'password_confirmation' => null]))
            ->assertSessionHasErrors('email');

        $this->put(route('admin.users.update', $target), $this->payload(['email' => $target->email, 'password' => null, 'password_confirmation' => null]))
            ->assertSessionHasNoErrors();
    }

    public function test_creator_cannot_change_their_own_role(): void
    {
        $creator = $this->userWith(Role::Creator);

        $this->actingAs($creator)
            ->put(route('admin.users.update', $creator), $this->payload(['email' => $creator->email, 'role' => 'user', 'password' => null, 'password_confirmation' => null]))
            ->assertSessionHasErrors(['role' => __('admin.errors.role_self')]);

        $this->assertSame(Role::Creator, $creator->fresh()->role);
    }

    public function test_creator_can_edit_their_own_name_when_the_role_field_is_absent(): void
    {
        $creator = $this->userWith(Role::Creator);

        $this->actingAs($creator)
            ->put(route('admin.users.update', $creator), [
                'name' => 'نام تازه‌ی سازنده',
                'email' => $creator->email,
            ])
            ->assertSessionHasNoErrors();

        $creator->refresh();

        $this->assertSame('نام تازه‌ی سازنده', $creator->name);
        $this->assertSame(Role::Creator, $creator->role);
    }

    public function test_the_role_select_is_locked_on_the_creators_own_edit_page(): void
    {
        $creator = $this->userWith(Role::Creator);
        $other = $this->userWith(Role::User);

        $this->actingAs($creator)->get(route('admin.users.edit', $creator))->assertOk()->assertSee(__('admin.users.role_locked'));
        $this->get(route('admin.users.edit', $other))->assertOk()->assertDontSee(__('admin.users.role_locked'));
    }

    public function test_role_is_not_mass_assignable_through_the_model(): void
    {
        $user = new User();
        $user->fill(['name' => 'x', 'email' => 'x@example.com', 'role' => 'creator']);

        $this->assertSame(Role::User, $user->role);
    }

    public function test_creator_cannot_delete_themselves(): void
    {
        $creator = $this->userWith(Role::Creator);

        $this->actingAs($creator)->delete(route('admin.users.destroy', $creator))->assertForbidden();

        $this->assertModelExists($creator);
    }

    public function test_creator_deletes_a_user_and_their_data_goes_but_songs_stay(): void
    {
        Storage::disk('public')->put('avatars/a.jpg', 'x');
        $target = $this->userWith(Role::Author, ['avatar_path' => 'avatars/a.jpg']);
        $song = Song::factory()->create(['created_by' => $target->id]);
        $comment = Comment::factory()->create(['user_id' => $target->id, 'song_id' => $song->id]);

        $this->actingAs($this->userWith(Role::Creator))
            ->delete(route('admin.users.destroy', $target))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', __('admin.users.deleted'));

        $this->assertModelMissing($target);
        $this->assertModelMissing($comment);
        $this->assertModelExists($song);
        $this->assertNull($song->fresh()->created_by);
        Storage::disk('public')->assertMissing('avatars/a.jpg');
    }

    public function test_avatar_token_is_promoted_and_the_old_one_removed(): void
    {
        $creator = $this->userWith(Role::Creator);
        Storage::disk('public')->put('avatars/old.jpg', 'old');
        $target = $this->userWith(Role::User, ['avatar_path' => 'avatars/old.jpg']);

        $token = $this->actingAs($creator)->postJson('/admin/uploads/images', [
            'image' => UploadedFile::fake()->createWithContent('a.png', base64_decode(self::PNG)),
        ])->json('token');

        $this->put(route('admin.users.update', $target), $this->payload(['email' => $target->email, 'avatar_token' => $token, 'password' => null, 'password_confirmation' => null]))
            ->assertSessionHasNoErrors();

        $target->refresh();

        $this->assertStringStartsWith('avatars/', $target->avatar_path);
        $this->assertNotSame('avatars/old.jpg', $target->avatar_path);
        Storage::disk('public')->assertExists($target->avatar_path);
        Storage::disk('public')->assertMissing('avatars/old.jpg');
    }

    public function test_create_and_edit_pages_render_for_the_creator(): void
    {
        $creator = $this->userWith(Role::Creator);

        $this->actingAs($creator)->get('/admin/users/create')->assertOk()->assertSee('name="password_confirmation"', false)->assertSee('data-image-upload', false);
        $this->get(route('admin.users.edit', $this->userWith(Role::User)))->assertOk()->assertSee('name="role"', false);
    }
}
