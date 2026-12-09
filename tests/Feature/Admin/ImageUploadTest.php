<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Artist;
use App\Models\Category;
use App\Models\User;
use App\Services\PublicFileStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageUploadTest extends TestCase
{
    use RefreshDatabase;

    // PNG یک‌پیکسلی؛ بدون نیاز به GD.
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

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

    private function png(string $name = 'image.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG));
    }

    private function upload(User $user, ?UploadedFile $file = null)
    {
        return $this->actingAs($user)->postJson('/admin/uploads/images', ['image' => $file ?? $this->png()]);
    }

    public function test_author_can_upload_and_gets_a_token_for_the_temporary_file(): void
    {
        $author = $this->userWith(Role::Author);

        $token = $this->upload($author)->assertOk()->assertJsonStructure(['token', 'url'])->json('token');

        $this->assertStringStartsWith('tmp/'.$author->id.'/', $token);
        Storage::disk('public')->assertExists($token);
    }

    public function test_guest_and_normal_user_cannot_upload(): void
    {
        $this->postJson('/admin/uploads/images', ['image' => $this->png()])->assertUnauthorized();

        $this->upload($this->userWith(Role::User))->assertForbidden();
    }

    public function test_non_image_is_rejected(): void
    {
        // فایل واقعی روی دیسک با محتوای متنی و پسوند png: نوع آن مثل آپلود واقعی از روی محتوا تشخیص داده می‌شود.
        $path = tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($path, 'not an image');

        try {
            $file = new UploadedFile($path, 'x.png', 'image/png', null, true);

            $this->upload($this->userWith(Role::Author), $file)->assertUnprocessable()->assertJsonValidationErrors('image');
        } finally {
            @unlink($path);
        }
    }

    public function test_token_is_promoted_to_the_final_directory_when_the_category_is_saved(): void
    {
        $author = $this->userWith(Role::Author);
        $token = $this->upload($author)->json('token');

        $this->actingAs($author)->post('/admin/categories', ['name' => 'پاپ', 'cover_token' => $token])
            ->assertRedirect(route('admin.categories.index'));

        $category = Category::query()->where('name', 'پاپ')->firstOrFail();

        $this->assertStringStartsWith('categories/', $category->cover_path);
        Storage::disk('public')->assertExists($category->cover_path);
        Storage::disk('public')->assertMissing($token);
    }

    public function test_another_users_token_is_rejected(): void
    {
        $owner = $this->userWith(Role::Author);
        $other = $this->userWith(Role::Author);
        $token = $this->upload($owner)->json('token');

        $this->actingAs($other)->post('/admin/categories', ['name' => 'راک', 'cover_token' => $token])
            ->assertSessionHasErrors('cover_token');

        $this->assertDatabaseMissing('categories', ['name' => 'راک']);
    }

    public function test_path_traversal_and_fake_tokens_are_rejected(): void
    {
        $author = $this->userWith(Role::Author);

        foreach (['tmp/'.$author->id.'/../../secret.txt', 'categories/other.jpg', 'tmp/'.$author->id.'/missing.jpg'] as $token) {
            $this->actingAs($author)->post('/admin/categories', ['name' => 'x', 'cover_token' => $token])
                ->assertSessionHasErrors('cover_token');
        }
    }

    public function test_replacing_the_photo_deletes_the_old_file(): void
    {
        $author = $this->userWith(Role::Author);
        Storage::disk('public')->put('artists/old.jpg', 'old');
        $artist = Artist::factory()->create(['photo_path' => 'artists/old.jpg']);

        $token = $this->upload($author)->json('token');

        $this->actingAs($author)->put(route('admin.artists.update', $artist), ['name' => $artist->name, 'photo_token' => $token])
            ->assertRedirect(route('admin.artists.index'));

        $artist->refresh();

        $this->assertNotSame('artists/old.jpg', $artist->photo_path);
        Storage::disk('public')->assertMissing('artists/old.jpg');
        Storage::disk('public')->assertExists($artist->photo_path);
    }

    public function test_remove_flag_deletes_the_current_photo(): void
    {
        $author = $this->userWith(Role::Author);
        Storage::disk('public')->put('artists/old.jpg', 'old');
        $artist = Artist::factory()->create(['photo_path' => 'artists/old.jpg']);

        $this->actingAs($author)->put(route('admin.artists.update', $artist), ['name' => $artist->name, 'remove_photo' => '1'])
            ->assertRedirect();

        $this->assertNull($artist->refresh()->photo_path);
        Storage::disk('public')->assertMissing('artists/old.jpg');
    }

    public function test_stale_temporary_files_are_purged_but_fresh_ones_stay(): void
    {
        $author = $this->userWith(Role::Author);
        $disk = Storage::disk('public');

        $disk->put('tmp/'.$author->id.'/stale.jpg', 'x');
        touch($disk->path('tmp/'.$author->id.'/stale.jpg'), now()->subDays(2)->getTimestamp());
        $disk->put('tmp/'.$author->id.'/fresh.jpg', 'x');

        app(PublicFileStorage::class)->purgeStaleTemporary();

        $disk->assertMissing('tmp/'.$author->id.'/stale.jpg');
        $disk->assertExists('tmp/'.$author->id.'/fresh.jpg');
    }

    public function test_stats_page_provides_chart_data(): void
    {
        $creator = $this->userWith(Role::Creator);

        $response = $this->actingAs($creator)->get('/admin/stats')->assertOk();

        $response->assertViewHas('stats', fn (array $stats) => count($stats['activity']['labels']) === 30
            && count($stats['activity']['datasets']) === 4
            && count($stats['activity']['datasets'][0]['data']) === 30
            && count($stats['comments']['items']) === 2);
        $response->assertSee('data-stats', false);
        $response->assertSee('data-initial', false);
    }
}
