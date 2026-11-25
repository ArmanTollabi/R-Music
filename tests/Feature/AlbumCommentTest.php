<?php

namespace Tests\Feature;

use App\Enums\CommentStatus;
use App\Enums\Role;
use App\Models\Album;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlbumCommentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function staff(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => Role::Author->value])->save();

        return $user;
    }

    public function test_guest_sees_login_prompt_and_cannot_post(): void
    {
        $album = Album::factory()->create();

        $this->get(route('albums.show', $album))->assertOk()->assertSee(__('site.comments.login_text'))->assertSee('id="comments"', false);
        $this->postJson(route('albums.comments.store', $album), ['body' => 'سلام'])->assertUnauthorized();
    }

    public function test_user_comment_is_pending_and_staff_comment_is_published(): void
    {
        $album = Album::factory()->create();

        $this->actingAs(User::factory()->create())->postJson(route('albums.comments.store', $album), ['body' => 'آلبوم قشنگی است'])
            ->assertCreated()->assertJsonPath('approved', false);

        $comment = Comment::firstOrFail();
        $this->assertSame($album->id, $comment->album_id);
        $this->assertNull($comment->song_id);
        $this->assertSame(CommentStatus::Pending, $comment->status);

        $this->actingAs($this->staff())->postJson(route('albums.comments.store', $album), ['body' => 'پیام نویسنده'])
            ->assertCreated()->assertJsonPath('approved', true);
    }

    public function test_only_approved_comments_are_public_and_counted(): void
    {
        $album = Album::factory()->create();
        Comment::factory()->onAlbum($album)->approved()->create(['body' => 'کامنت تأییدشده']);
        Comment::factory()->onAlbum($album)->create(['body' => 'کامنت در انتظار']);

        $this->get(route('albums.show', $album))
            ->assertOk()
            ->assertSee('کامنت تأییدشده')
            ->assertDontSee('کامنت در انتظار');
    }

    public function test_reply_must_belong_to_same_album_and_goes_under_root(): void
    {
        $album = Album::factory()->create();
        $root = Comment::factory()->onAlbum($album)->approved()->create();
        $other = Comment::factory()->onAlbum()->approved()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('albums.comments.store', $album), ['body' => 'پاسخ', 'parent_id' => $other->id])
            ->assertUnprocessable()->assertJsonValidationErrors('parent_id');

        $this->actingAs($user)->postJson(route('albums.comments.store', $album), ['body' => 'پاسخ', 'parent_id' => $root->id])
            ->assertCreated()->assertJsonPath('parent_id', $root->id);
    }

    public function test_unpublished_album_rejects_comments(): void
    {
        $album = Album::factory()->draft()->create();

        $this->actingAs(User::factory()->create())->postJson(route('albums.comments.store', $album), ['body' => 'سلام'])->assertNotFound();
    }

    public function test_album_comments_can_be_edited_and_deleted_and_redirect_to_album(): void
    {
        $album = Album::factory()->create();
        $owner = User::factory()->create();
        $comment = Comment::factory()->onAlbum($album)->approved()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)->put(route('comments.update', $comment), ['body' => 'متن تازه'])
            ->assertRedirect(route('albums.show', $album).'#comment-'.$comment->id);
        $this->assertSame('متن تازه', $comment->fresh()->body);

        $this->actingAs($owner)->delete(route('comments.destroy', $comment))->assertRedirect(route('albums.show', $album).'#comments');
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_deleting_album_removes_its_comments(): void
    {
        $album = Album::factory()->create();
        Comment::factory()->onAlbum($album)->approved()->count(2)->create();

        $album->delete();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_admin_comments_list_shows_album_comments_with_link(): void
    {
        $album = Album::factory()->create();
        Comment::factory()->onAlbum($album)->approved()->create();

        $this->actingAs($this->staff())->get(route('admin.comments.index', ['status' => 'all']))
            ->assertOk()
            ->assertSee('href="'.route('albums.show', $album).'"', false)
            ->assertSee(__('admin.comments.type_album'));
    }
}
