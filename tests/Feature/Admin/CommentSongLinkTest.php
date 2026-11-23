<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Comment;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentSongLinkTest extends TestCase
{
    use RefreshDatabase;

    private function author(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => Role::Author->value])->save();

        return $user;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_song_title_links_to_public_page_when_published(): void
    {
        $song = Song::factory()->create();
        Comment::factory()->create(['song_id' => $song->id]);

        $this->actingAs($this->author())->get(route('admin.comments.index'))
            ->assertOk()
            ->assertSee('href="'.route('songs.show', $song).'"', false);
    }

    public function test_unpublished_song_is_plain_text(): void
    {
        $song = Song::factory()->create(['published_at' => now()->addDay()]);
        Comment::factory()->create(['song_id' => $song->id]);

        $this->actingAs($this->author())->get(route('admin.comments.index'))
            ->assertOk()
            ->assertSee($song->title)
            ->assertDontSee('href="'.route('songs.show', $song).'"', false);
    }
}
