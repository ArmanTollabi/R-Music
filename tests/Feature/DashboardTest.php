<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
    }

    private function userWith(Role $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role->value])->save();

        return $user;
    }

    private function png(string $name = 'a.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG));
    }

    /** @return array<string, array{0: Role}> */
    public static function roles(): array
    {
        return ['user' => [Role::User], 'author' => [Role::Author], 'creator' => [Role::Creator]];
    }

    // ---------- دسترسی و هدر ----------

    public function test_guests_are_redirected_to_login(): void
    {
        foreach (['dashboard.profile', 'dashboard.likes'] as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
        }
        $this->postJson(route('dashboard.avatar.upload'))->assertUnauthorized();
        $this->putJson(route('dashboard.avatar.update'))->assertUnauthorized();
        $this->post(route('songs.like', Song::factory()->create()))->assertRedirect(route('login'));
    }

    #[DataProvider('roles')]
    public function test_every_role_can_open_dashboard_and_sees_user_menu(Role $role): void
    {
        $user = $this->userWith($role);

        $this->actingAs($user)->get(route('dashboard.profile'))->assertOk()->assertSee($user->email)->assertSee(__('site.account.likes'));
        $this->actingAs($user)->get(route('dashboard.likes'))->assertOk();

        $this->actingAs($user)->get('/')
            ->assertSee($user->name)
            ->assertSee(route('dashboard.profile'), false)
            ->assertSee(route('dashboard.likes'), false)
            ->assertSee('aria-haspopup="true"', false);
    }

    public function test_guest_header_has_no_user_menu(): void
    {
        $this->get('/')->assertDontSee(route('dashboard.profile'), false);
    }

    // ---------- اطلاعات کاربری ----------

    public function test_email_is_shown_read_only(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard.profile'))->assertSee('readonly', false)->assertSee(__('site.account.email_hint'));
    }

    public function test_name_can_be_changed_but_email_and_role_cannot(): void
    {
        $user = $this->userWith(Role::User);
        $email = $user->email;

        $this->actingAs($user)->put(route('dashboard.profile.update'), [
            'name' => 'نام جدید',
            'email' => 'hacker@example.com',
            'role' => 'creator',
        ])->assertRedirect(route('dashboard.profile'))->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('نام جدید', $user->name);
        $this->assertSame($email, $user->email);
        $this->assertSame(Role::User, $user->role);
    }

    public function test_name_is_validated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('dashboard.profile.update'), ['name' => ''])->assertSessionHasErrors('name');
        $this->actingAs($user)->put(route('dashboard.profile.update'), ['name' => str_repeat('ا', 61)])->assertSessionHasErrors('name');
    }

    // ---------- آواتار ----------

    public function test_avatar_upload_then_autosave_sets_avatar_and_replaces_old(): void
    {
        $user = User::factory()->create();

        $token = $this->actingAs($user)->postJson(route('dashboard.avatar.upload'), ['image' => $this->png()])
            ->assertOk()->json('token');
        Storage::disk('public')->assertExists($token);

        $url = $this->putJson(route('dashboard.avatar.update'), ['avatar_token' => $token])->assertOk()->json('url');

        $user->refresh();
        $this->assertNotNull($user->avatar_path);
        $this->assertStringStartsWith('avatars/', $user->avatar_path);
        Storage::disk('public')->assertExists($user->avatar_path);
        Storage::disk('public')->assertMissing($token);
        $this->assertSame($user->avatarUrl(), $url);

        $old = $user->avatar_path;
        $second = $this->postJson(route('dashboard.avatar.upload'), ['image' => $this->png('b.png')])->json('token');
        $this->putJson(route('dashboard.avatar.update'), ['avatar_token' => $second])->assertOk();

        Storage::disk('public')->assertMissing($old);
        $this->assertNotSame($old, $user->fresh()->avatar_path);
    }

    public function test_avatar_can_be_removed(): void
    {
        $user = User::factory()->create(['avatar_path' => 'avatars/x.jpg']);
        Storage::disk('public')->put('avatars/x.jpg', 'x');

        $this->actingAs($user)->putJson(route('dashboard.avatar.update'), ['remove_avatar' => true])->assertOk()->assertJsonPath('url', null);

        $this->assertNull($user->fresh()->avatar_path);
        Storage::disk('public')->assertMissing('avatars/x.jpg');
    }

    public function test_avatar_rejects_non_images_and_big_files(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('dashboard.avatar.upload'), ['image' => UploadedFile::fake()->create('x.txt', 5, 'text/plain')])
            ->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->actingAs($user)->postJson(route('dashboard.avatar.upload'), ['image' => UploadedFile::fake()->create('big.png', 3000, 'image/png')])
            ->assertUnprocessable();
    }

    public function test_avatar_token_of_another_user_or_invalid_is_rejected(): void
    {
        $other = User::factory()->create();
        $mine = User::factory()->create();

        $foreign = $this->actingAs($other)->postJson(route('dashboard.avatar.upload'), ['image' => $this->png()])->json('token');

        $this->actingAs($mine)->putJson(route('dashboard.avatar.update'), ['avatar_token' => $foreign])->assertUnprocessable()->assertJsonValidationErrors('avatar_token');
        $this->putJson(route('dashboard.avatar.update'), ['avatar_token' => 'tmp/'.$mine->id.'/../../.env'])->assertUnprocessable();
        $this->putJson(route('dashboard.avatar.update'), ['avatar_token' => 'avatars/other.jpg'])->assertUnprocessable();

        $this->assertNull($mine->fresh()->avatar_path);
    }

    // ---------- پسندها ----------

    public function test_user_can_like_and_unlike(): void
    {
        $user = User::factory()->create();
        $song = Song::factory()->create();

        $this->actingAs($user)->post(route('songs.like', $song))->assertRedirect()->assertSessionHas('success');
        $this->post(route('songs.like', $song)); // دوباره: تکراری ثبت نمی‌شود
        $this->assertSame(1, $user->likedSongs()->count());

        $this->delete(route('songs.unlike', $song))->assertRedirect();
        $this->assertSame(0, $user->likedSongs()->count());
    }

    public function test_cannot_like_unpublished_songs(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('songs.like', Song::factory()->draft()->create()))->assertNotFound();
        $this->post(route('songs.like', Song::factory()->create(['published_at' => now()->addDay()])))->assertNotFound();
        $this->assertSame(0, $user->likedSongs()->count());
    }

    public function test_likes_page_lists_only_own_published_liked_songs_newest_first(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $a = Song::factory()->create(['title' => 'پسند اول']);
        $b = Song::factory()->create(['title' => 'پسند دوم']);
        $hidden = Song::factory()->create(['title' => 'پسند پنهان‌شده']);
        $foreign = Song::factory()->create(['title' => 'پسند دیگری']);

        $user->likedSongs()->attach($a->id, ['created_at' => now()->subDay(), 'updated_at' => now()]);
        $user->likedSongs()->attach($b->id, ['created_at' => now(), 'updated_at' => now()]);
        $user->likedSongs()->attach($hidden->id);
        Song::whereKey($hidden->id)->update(['published_at' => null]);
        $other->likedSongs()->attach($foreign->id);

        $response = $this->actingAs($user)->get(route('dashboard.likes'))->assertOk();

        $response->assertSee('پسند اول')->assertSee('پسند دوم')->assertDontSee('پسند پنهان‌شده')->assertDontSee('پسند دیگری');
        $titles = $response->viewData('songs')->pluck('title')->all();
        $this->assertSame(['پسند دوم', 'پسند اول'], $titles);
    }

    public function test_remove_buttons_ask_for_confirmation_before_ajax_removal(): void
    {
        $user = User::factory()->create();
        $song = Song::factory()->create(['title' => 'آهنگ برای حذف']);
        $user->likedSongs()->attach($song->id);

        $response = $this->actingAs($user)->get(route('dashboard.likes'))->assertOk();

        $response->assertSee('data-confirm', false)
            ->assertSee('data-confirm-variant="danger"', false)
            ->assertSee('data-like-remove', false)
            ->assertSee(__('site.like.confirm_message', ['title' => 'آهنگ برای حذف']), false);

        // مودال تأیید مشترک باید یک بار در صفحه باشد (همان که خروج از حساب هم استفاده می‌کند).
        $this->assertSame(1, substr_count($response->getContent(), 'id="confirm-modal"'));
    }

    public function test_empty_likes_message(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard.likes'))->assertSee(__('site.account.no_likes'));
    }

    public function test_song_page_shows_like_state(): void
    {
        $song = Song::factory()->create();
        $user = User::factory()->create();

        $this->get(route('songs.show', $song))->assertSee(__('site.like.login'));
        $this->actingAs($user)->get(route('songs.show', $song))->assertSee(__('site.like.add'));

        $user->likedSongs()->attach($song);
        $this->get(route('songs.show', $song))->assertSee('aria-pressed="true"', false)->assertSee(__('site.like.remove'));
    }

    public function test_like_and_unlike_via_ajax_return_json_with_count(): void
    {
        $song = Song::factory()->create();
        $other = User::factory()->create();
        $other->likedSongs()->attach($song);
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('songs.like', $song))
            ->assertOk()->assertJson(['liked' => true, 'count' => 2])->assertJsonStructure(['message']);

        $this->deleteJson(route('songs.unlike', $song))
            ->assertOk()->assertJson(['liked' => false, 'count' => 1]);

        $this->assertSame(0, $user->likedSongs()->count());
    }

    public function test_ajax_like_requires_login_and_published_song(): void
    {
        $song = Song::factory()->create();

        $this->postJson(route('songs.like', $song))->assertUnauthorized();
        $this->actingAs(User::factory()->create())->postJson(route('songs.like', Song::factory()->draft()->create()))->assertNotFound();
    }

    public function test_like_form_is_wired_for_ajax(): void
    {
        $song = Song::factory()->create();

        $this->actingAs(User::factory()->create())->get(route('songs.show', $song))
            ->assertSee('data-like-form', false)
            ->assertSee('data-like-url="'.route('songs.like', $song).'"', false)
            ->assertSee('data-unlike-url="'.route('songs.unlike', $song).'"', false);
    }
}
