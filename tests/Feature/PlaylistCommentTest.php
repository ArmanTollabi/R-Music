<?php

namespace Tests\Feature;

use App\Enums\CommentStatus;
use App\Enums\Role;
use App\Models\Comment;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlaylistCommentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function playlist(): Playlist
    {
        $playlist = Playlist::factory()->public()->create();
        $playlist->songs()->attach(Song::factory()->create()->id, ['position' => 1]);

        return $playlist;
    }

    private function staff(Role $role = Role::Author): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role->value])->save();

        return $user;
    }

    public function test_guest_sees_login_prompt_and_cannot_post(): void
    {
        $playlist = $this->playlist();

        $this->get(route('playlists.show', $playlist))->assertOk()->assertSee('id="comments"', false)->assertSee(__('site.comments.login_text'));
        $this->postJson(route('playlists.comments.store', $playlist), ['body' => 'سلام'])->assertUnauthorized();
    }

    public function test_user_comment_is_pending_staff_comment_is_published(): void
    {
        $playlist = $this->playlist();

        $this->actingAs(User::factory()->create())->postJson(route('playlists.comments.store', $playlist), ['body' => 'پلی‌لیست قشنگی است'])
            ->assertCreated()->assertJsonPath('approved', false);

        $comment = Comment::firstOrFail();
        $this->assertSame($playlist->id, $comment->playlist_id);
        $this->assertNull($comment->song_id);
        $this->assertNull($comment->album_id);
        $this->assertSame(CommentStatus::Pending, $comment->status);

        $this->actingAs($this->staff())->postJson(route('playlists.comments.store', $playlist), ['body' => 'پیام نویسنده'])
            ->assertCreated()->assertJsonPath('approved', true);
    }

    public function test_only_approved_comments_are_public_and_counted(): void
    {
        $playlist = $this->playlist();
        Comment::factory()->onPlaylist($playlist)->approved()->create(['body' => 'کامنت تأییدشده']);
        Comment::factory()->onPlaylist($playlist)->create(['body' => 'کامنت در انتظار']);

        $this->get(route('playlists.show', $playlist))->assertOk()->assertSee('کامنت تأییدشده')->assertDontSee('کامنت در انتظار');
    }

    public function test_cannot_comment_on_private_playlist(): void
    {
        $owner = User::factory()->create();
        $private = Playlist::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)->postJson(route('playlists.comments.store', $private), ['body' => 'سلام'])->assertNotFound();
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_reply_must_belong_to_same_playlist_and_goes_under_root(): void
    {
        $playlist = $this->playlist();
        $root = Comment::factory()->onPlaylist($playlist)->approved()->create();
        $other = Comment::factory()->onPlaylist()->approved()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('playlists.comments.store', $playlist), ['body' => 'پاسخ', 'parent_id' => $other->id])
            ->assertUnprocessable()->assertJsonValidationErrors('parent_id');

        $reply = $this->postJson(route('playlists.comments.store', $playlist), ['body' => 'پاسخ', 'parent_id' => $root->id])
            ->assertCreated()->assertJsonPath('parent_id', $root->id);
        $this->assertNotNull($reply);
    }

    public function test_owner_can_edit_and_delete_and_redirects_go_to_playlist(): void
    {
        $playlist = $this->playlist();
        $owner = User::factory()->create();
        $comment = Comment::factory()->onPlaylist($playlist)->approved()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)->put(route('comments.update', $comment), ['body' => 'متن تازه'])
            ->assertRedirect(route('playlists.show', $playlist).'#comment-'.$comment->id);
        $this->assertSame('متن تازه', $comment->fresh()->body);

        $this->delete(route('comments.destroy', $comment))->assertRedirect(route('playlists.show', $playlist).'#comments');
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_deleting_playlist_removes_its_comments(): void
    {
        $playlist = $this->playlist();
        Comment::factory()->onPlaylist($playlist)->approved()->count(2)->create();

        $playlist->delete();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_admin_comments_list_shows_playlist_comments_with_link(): void
    {
        $playlist = $this->playlist();
        Comment::factory()->onPlaylist($playlist)->approved()->create();

        $this->actingAs($this->staff())->get(route('admin.comments.index', ['status' => 'all']))
            ->assertOk()
            ->assertSee('href="'.route('playlists.show', $playlist).'"', false)
            ->assertSee(__('admin.comments.type_playlist'));
    }

    public function test_admin_edit_page_works_for_playlist_comment(): void
    {
        $comment = Comment::factory()->onPlaylist()->approved()->create();

        $this->actingAs($this->staff())->get(route('admin.comments.edit', $comment))->assertOk();
    }
}
