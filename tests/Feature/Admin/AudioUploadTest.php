<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AudioUploadTest extends TestCase
{
    use RefreshDatabase;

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

    private function mp3(string $name = 'song.mp3', int $kb = 300): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kb, 'audio/mpeg');
    }

    public function test_author_uploads_an_mp3_and_gets_token_name_and_size(): void
    {
        $author = $this->userWith(Role::Author);

        $response = $this->actingAs($author)
            ->postJson('/admin/uploads/audio', ['audio' => $this->mp3('my song.mp3')])
            ->assertOk()
            ->assertJsonStructure(['token', 'url', 'name', 'size'])
            ->assertJsonPath('name', 'my song.mp3');

        $this->assertStringStartsWith('tmp/'.$author->id.'/', $response->json('token'));
        Storage::disk('public')->assertExists($response->json('token'));
    }

    public function test_guest_and_normal_user_cannot_upload(): void
    {
        $this->postJson('/admin/uploads/audio', ['audio' => $this->mp3()])->assertUnauthorized();

        $this->actingAs($this->userWith(Role::User))
            ->postJson('/admin/uploads/audio', ['audio' => $this->mp3()])
            ->assertForbidden();
    }

    public function test_only_mp3_is_accepted(): void
    {
        $this->actingAs($this->userWith(Role::Author))
            ->postJson('/admin/uploads/audio', ['audio' => UploadedFile::fake()->create('a.txt', 10, 'text/plain')])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('audio');
    }

    public function test_a_file_of_exactly_64_megabytes_is_accepted(): void
    {
        $this->actingAs($this->userWith(Role::Author))
            ->postJson('/admin/uploads/audio', ['audio' => $this->mp3('max.mp3', 65536)])
            ->assertOk();
    }

    public function test_files_over_the_limit_are_rejected(): void
    {
        $this->actingAs($this->userWith(Role::Author))
            ->postJson('/admin/uploads/audio', ['audio' => $this->mp3('big.mp3', 65537)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('audio');
    }
}
