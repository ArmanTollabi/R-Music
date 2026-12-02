<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArchiveUploadTest extends TestCase
{
    use RefreshDatabase;

    private const ZIP_HEAD = "PK\x03\x04";

    private User $author;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');

        $this->author = User::factory()->create();
        $this->author->forceFill(['role' => Role::Author->value])->save();
    }

    private function chunk(string $uploadId, int $index, int $total, string $content, string $name = 'My Album.zip'): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->author)->postJson(route('admin.uploads.archive'), [
            'chunk' => UploadedFile::fake()->createWithContent('chunk.part', $content),
            'upload_id' => $uploadId,
            'index' => $index,
            'total' => $total,
            'name' => $name,
        ]);
    }

    public function test_single_chunk_zip_becomes_a_temporary_token_with_the_original_name(): void
    {
        $response = $this->chunk(str_repeat('a', 32), 0, 1, self::ZIP_HEAD.'data')
            ->assertOk()
            ->assertJsonPath('complete', true)
            ->assertJsonPath('size', 8)
            ->assertJsonPath('name', 'My Album.zip');

        $token = $response->json('token');

        $this->assertStringStartsWith('tmp/'.$this->author->id.'/', $token);
        $this->assertStringEndsWith('__My Album.zip', $token);
        $this->assertSame(self::ZIP_HEAD.'data', Storage::disk('public')->get($token));
    }

    public function test_chunks_are_joined_in_order_even_when_they_arrive_out_of_order(): void
    {
        $id = str_repeat('b', 32);

        $this->chunk($id, 1, 3, 'BBBB')->assertOk()->assertJsonPath('complete', false);
        $this->chunk($id, 0, 3, self::ZIP_HEAD.'AAAA')->assertOk()->assertJsonPath('complete', false);
        $response = $this->chunk($id, 2, 3, 'CCCC')->assertOk()->assertJsonPath('complete', true);

        $this->assertSame(self::ZIP_HEAD.'AAAABBBBCCCC', Storage::disk('public')->get($response->json('token')));
        // تکه‌ها بعد از ساخت فایل پاک می‌شوند.
        $this->assertSame([], Storage::disk('public')->allFiles('tmp/'.$this->author->id.'/chunks'));
    }

    public function test_rar_with_a_valid_signature_is_accepted(): void
    {
        $this->chunk(str_repeat('c', 32), 0, 1, "Rar!\x1A\x07\x00data", 'pack.rar')
            ->assertOk()
            ->assertJsonPath('complete', true);
    }

    public function test_only_zip_and_rar_names_are_accepted(): void
    {
        $this->chunk(str_repeat('d', 32), 0, 1, self::ZIP_HEAD.'x', 'song.mp3')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('archive');
    }

    public function test_a_fake_zip_without_the_real_signature_is_rejected_and_cleaned_up(): void
    {
        $this->chunk(str_repeat('e', 32), 0, 1, 'this is not a zip', 'fake.zip')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('archive');

        $this->assertSame([], Storage::disk('public')->allFiles('tmp/'.$this->author->id));
    }

    public function test_a_rar_name_with_a_zip_signature_is_rejected(): void
    {
        $this->chunk(str_repeat('f', 32), 0, 1, self::ZIP_HEAD.'x', 'wrong.rar')->assertUnprocessable();
    }

    public function test_request_validation(): void
    {
        $this->chunk('not-hex', 0, 1, self::ZIP_HEAD)->assertUnprocessable()->assertJsonValidationErrors('upload_id');
        $this->chunk(str_repeat('a', 32), 2, 2, self::ZIP_HEAD)->assertUnprocessable()->assertJsonValidationErrors('index');
        $this->chunk(str_repeat('a', 32), 0, 100000, self::ZIP_HEAD)->assertUnprocessable()->assertJsonValidationErrors('total');
    }

    public function test_guest_and_normal_user_cannot_upload(): void
    {
        $payload = ['chunk' => UploadedFile::fake()->createWithContent('c.part', self::ZIP_HEAD), 'upload_id' => str_repeat('a', 32), 'index' => 0, 'total' => 1, 'name' => 'a.zip'];

        $this->postJson(route('admin.uploads.archive'), $payload)->assertUnauthorized();

        $user = User::factory()->create();
        $this->actingAs($user)->postJson(route('admin.uploads.archive'), $payload)->assertForbidden();
    }
}
