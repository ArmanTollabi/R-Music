<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Comment;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** ویرایش و حذف کامنت در صفحه‌های عمومی: صاحب کامنت (بعد از تأیید) و سازنده. */
class CommentManageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function withRole(Role $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role->value])->save();

        return $user;
    }

    public function test_owner_can_edit_approved_comment_and_it_is_marked_edited(): void
    {
        $owner = User::factory()->create();
        $comment = Comment::factory()->approved()->create(['user_id' => $owner->id, 'body' => 'متن قدیمی']);

        $this->actingAs($owner)->putJson(route('comments.update', $comment), ['body' => '  متن جدید  '])
            ->assertOk()
            ->assertJsonPath('body', 'متن جدید')
            ->assertJsonPath('edited', true);

        $comment->refresh();
        $this->assertSame('متن جدید', $comment->body);
        $this->assertNotNull($comment->edited_at);
        $this->assertTrue($comment->isApproved());
    }

    public function test_owner_cannot_edit_pending_comment(): void
    {
        $owner = User::factory()->create();
        $comment = Comment::factory()->create(['user_id' => $owner->id, 'body' => 'در انتظار']);

        $this->actingAs($owner)->putJson(route('comments.update', $comment), ['body' => 'تغییر'])->assertForbidden();
        $this->assertSame('در انتظار', $comment->fresh()->body);
    }

    public function test_other_user_and_author_cannot_edit_but_creator_can(): void
    {
        $comment = Comment::factory()->approved()->create(['body' => 'متن اصلی']);

        $this->actingAs(User::factory()->create())->putJson(route('comments.update', $comment), ['body' => 'هک'])->assertForbidden();
        $this->actingAs($this->withRole(Role::Author))->putJson(route('comments.update', $comment), ['body' => 'هک'])->assertForbidden();
        $this->assertSame('متن اصلی', $comment->fresh()->body);

        $this->actingAs($this->withRole(Role::Creator))->putJson(route('comments.update', $comment), ['body' => 'ویرایش سازنده'])->assertOk();
        $this->assertSame('ویرایش سازنده', $comment->fresh()->body);
    }

    public function test_guest_cannot_edit_or_delete(): void
    {
        $comment = Comment::factory()->approved()->create();

        $this->putJson(route('comments.update', $comment), ['body' => 'سلام'])->assertUnauthorized();
        $this->deleteJson(route('comments.destroy', $comment))->assertUnauthorized();
        $this->assertDatabaseCount('comments', 1);
    }

    public function test_edit_validation(): void
    {
        $owner = User::factory()->create();
        $comment = Comment::factory()->approved()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)->putJson(route('comments.update', $comment), ['body' => ''])->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->actingAs($owner)->putJson(route('comments.update', $comment), ['body' => str_repeat('ا', 1001)])->assertUnprocessable();
    }

    public function test_owner_can_delete_own_comment_even_when_pending(): void
    {
        $owner = User::factory()->create();
        $comment = Comment::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)->deleteJson(route('comments.destroy', $comment))->assertOk()->assertJsonPath('removed', 0);
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_other_user_and_author_cannot_delete_but_creator_can(): void
    {
        $comment = Comment::factory()->approved()->create();

        $this->actingAs(User::factory()->create())->deleteJson(route('comments.destroy', $comment))->assertForbidden();
        $this->actingAs($this->withRole(Role::Author))->deleteJson(route('comments.destroy', $comment))->assertForbidden();
        $this->assertDatabaseCount('comments', 1);

        $this->actingAs($this->withRole(Role::Creator))->deleteJson(route('comments.destroy', $comment))->assertOk();
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_deleting_root_reports_removed_approved_count_and_removes_replies(): void
    {
        $owner = User::factory()->create();
        $root = Comment::factory()->approved()->create(['user_id' => $owner->id]);
        Comment::factory()->approved()->replyTo($root)->count(2)->create();
        Comment::factory()->replyTo($root)->create(); // در انتظار: شمرده نمی‌شود

        $this->actingAs($owner)->deleteJson(route('comments.destroy', $root))->assertOk()->assertJsonPath('removed', 3);
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_non_ajax_delete_redirects_back_to_the_song_page(): void
    {
        $song = Song::factory()->create();
        $owner = User::factory()->create();
        $comment = Comment::factory()->approved()->create(['song_id' => $song->id, 'user_id' => $owner->id]);

        $this->actingAs($owner)->delete(route('comments.destroy', $comment))
            ->assertRedirect(route('songs.show', $song).'#comments');
    }

    public function test_page_shows_edit_and_delete_buttons_by_permission(): void
    {
        $song = Song::factory()->create();
        $owner = User::factory()->create();
        $mine = Comment::factory()->approved()->create(['song_id' => $song->id, 'user_id' => $owner->id]);
        $theirs = Comment::factory()->approved()->create(['song_id' => $song->id]);

        $this->actingAs($owner)->get(route('songs.show', $song))
            ->assertSee(route('comments.update', $mine), false)
            ->assertSee(route('comments.destroy', $mine), false)
            ->assertDontSee(route('comments.update', $theirs), false)
            ->assertDontSee(route('comments.destroy', $theirs), false);

        $this->actingAs($this->withRole(Role::Creator))->get(route('songs.show', $song))
            ->assertSee(route('comments.update', $theirs), false)
            ->assertSee(route('comments.destroy', $theirs), false);

        $this->actingAs($this->withRole(Role::Author))->get(route('songs.show', $song))
            ->assertDontSee(route('comments.destroy', $theirs), false);
    }

    public function test_edited_label_is_shown_after_edit(): void
    {
        $song = Song::factory()->create();
        $comment = Comment::factory()->approved()->create(['song_id' => $song->id, 'edited_at' => now()]);

        $this->get(route('songs.show', $song))->assertSee('data-comment-edited', false)->assertDontSee('data-comment-edited hidden', false);
        $this->assertTrue($comment->fresh()->wasEdited());
    }
}
