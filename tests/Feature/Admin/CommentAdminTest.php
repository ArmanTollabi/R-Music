<?php

namespace Tests\Feature\Admin;

use App\Enums\CommentStatus;
use App\Enums\Role;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentAdminTest extends TestCase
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

    public function test_guest_is_sent_to_login_and_normal_user_is_forbidden(): void
    {
        $this->get('/admin/comments')->assertRedirect(route('login'));

        $this->actingAs($this->userWith(Role::User))->get('/admin/comments')->assertForbidden();
    }

    public function test_index_defaults_to_pending_and_can_filter(): void
    {
        $pending = Comment::factory()->create(['body' => 'کامنت منتظر']);
        $approved = Comment::factory()->approved()->create(['body' => 'کامنت تأییدشده']);

        $this->actingAs($this->userWith(Role::Author))
            ->get('/admin/comments')
            ->assertOk()
            ->assertSee('کامنت منتظر')
            ->assertDontSee('کامنت تأییدشده');

        $this->get('/admin/comments?status=approved')->assertSee('کامنت تأییدشده')->assertDontSee('کامنت منتظر');
        $this->get('/admin/comments?status=all')->assertSee('کامنت منتظر')->assertSee('کامنت تأییدشده');
        $this->get('/admin/comments?status=nonsense')->assertSee('کامنت منتظر');
    }

    public function test_index_search_matches_body_and_user_name(): void
    {
        $user = User::factory()->create(['name' => 'کاربر یکتا']);
        Comment::factory()->create(['body' => 'متن اول', 'user_id' => $user->id]);
        Comment::factory()->create(['body' => 'متن دوم']);

        $this->actingAs($this->userWith(Role::Author));

        $this->get('/admin/comments?status=all&q=یکتا')->assertSee('متن اول')->assertDontSee('متن دوم');
        $this->get('/admin/comments?status=all&q=دوم')->assertSee('متن دوم')->assertDontSee('متن اول');
    }

    public function test_replies_show_who_they_answer(): void
    {
        $parent = Comment::factory()->approved()->create();
        Comment::factory()->replyTo($parent)->create();

        $this->actingAs($this->userWith(Role::Author))
            ->get('/admin/comments?status=all')
            ->assertSee(__('admin.comments.replying_to', ['name' => $parent->user->name]));
    }

    public function test_author_approves_a_comment_and_it_records_who_and_when(): void
    {
        $author = $this->userWith(Role::Author);
        $comment = Comment::factory()->create();

        $this->actingAs($author)
            ->patch(route('admin.comments.status', $comment), ['status' => 'approved'])
            ->assertRedirect()
            ->assertSessionHas('success', __('admin.comments.approved'));

        $comment->refresh();

        $this->assertSame(CommentStatus::Approved, $comment->status);
        $this->assertSame($author->id, $comment->approved_by);
        $this->assertNotNull($comment->approved_at);
    }

    public function test_a_comment_can_be_returned_to_pending(): void
    {
        $author = $this->userWith(Role::Author);
        $comment = Comment::factory()->approved($author)->create();

        $this->actingAs($author)->patch(route('admin.comments.status', $comment), ['status' => 'pending'])->assertRedirect();

        $comment->refresh();

        $this->assertSame(CommentStatus::Pending, $comment->status);
        $this->assertNull($comment->approved_by);
        $this->assertNull($comment->approved_at);
    }

    public function test_status_must_be_valid(): void
    {
        $this->actingAs($this->userWith(Role::Author))
            ->patch(route('admin.comments.status', Comment::factory()->create()), ['status' => 'banana'])
            ->assertSessionHasErrors('status');
    }

    public function test_normal_user_cannot_change_status(): void
    {
        $comment = Comment::factory()->create();

        $this->actingAs($this->userWith(Role::User))
            ->patch(route('admin.comments.status', $comment), ['status' => 'approved'])
            ->assertForbidden();

        $this->assertSame(CommentStatus::Pending, $comment->fresh()->status);
    }

    public function test_staff_can_edit_an_approved_comment(): void
    {
        $comment = Comment::factory()->approved()->create();

        $this->actingAs($this->userWith(Role::Author))->get(route('admin.comments.edit', $comment))->assertOk()->assertSee($comment->body);

        $this->put(route('admin.comments.update', $comment), ['body' => '  متن اصلاح‌شده  '])
            ->assertRedirect(route('admin.comments.index', ['status' => 'approved']))
            ->assertSessionHas('success', __('admin.comments.updated'));

        $this->assertSame('متن اصلاح‌شده', $comment->fresh()->body);
    }

    public function test_a_pending_comment_cannot_be_edited(): void
    {
        $comment = Comment::factory()->create(['body' => 'اصلی']);
        $author = $this->userWith(Role::Author);

        $this->actingAs($author)->get(route('admin.comments.edit', $comment))->assertForbidden();
        $this->put(route('admin.comments.update', $comment), ['body' => 'تغییر'])->assertForbidden();

        $this->assertSame('اصلی', $comment->fresh()->body);
    }

    public function test_edit_validates_the_body(): void
    {
        $comment = Comment::factory()->approved()->create();

        $this->actingAs($this->userWith(Role::Author));

        $this->put(route('admin.comments.update', $comment), ['body' => '   '])->assertSessionHasErrors('body');
        $this->put(route('admin.comments.update', $comment), ['body' => str_repeat('آ', 2001)])->assertSessionHasErrors('body');
    }

    public function test_normal_user_cannot_edit(): void
    {
        $comment = Comment::factory()->approved()->create();

        $this->actingAs($this->userWith(Role::User))->put(route('admin.comments.update', $comment), ['body' => 'x'])->assertForbidden();
    }

    public function test_author_cannot_delete_others_comments_but_can_delete_their_own(): void
    {
        $author = $this->userWith(Role::Author);
        $others = Comment::factory()->approved()->create();
        $own = Comment::factory()->approved()->create(['user_id' => $author->id]);

        $this->actingAs($author)->delete(route('admin.comments.destroy', $others))->assertForbidden();
        $this->assertModelExists($others);

        $this->delete(route('admin.comments.destroy', $own))->assertRedirect()->assertSessionHas('success', __('admin.comments.deleted'));
        $this->assertModelMissing($own);
    }

    public function test_creator_deletes_any_comment_and_its_replies_go_with_it(): void
    {
        $parent = Comment::factory()->approved()->create();
        $reply = Comment::factory()->replyTo($parent)->approved()->create();

        $this->actingAs($this->userWith(Role::Creator))->delete(route('admin.comments.destroy', $parent))->assertRedirect();

        $this->assertModelMissing($parent);
        $this->assertModelMissing($reply);
    }

    public function test_row_actions_follow_the_policy_in_the_page(): void
    {
        $comment = Comment::factory()->approved()->create();

        $this->actingAs($this->userWith(Role::Author))
            ->get('/admin/comments?status=all')
            ->assertSee(route('admin.comments.edit', $comment), false)
            ->assertDontSee('value="DELETE"', false);

        $this->actingAs($this->userWith(Role::Creator))
            ->get('/admin/comments?status=all')
            ->assertSee('value="DELETE"', false);
    }

    public function test_long_comments_get_a_continue_button_with_the_full_text(): void
    {
        $long = str_repeat('متن بلند ', 40).'پایان‌یکتا';
        Comment::factory()->create(['body' => $long]);
        Comment::factory()->create(['body' => 'کوتاه']);

        $this->actingAs($this->userWith(Role::Author))
            ->get('/admin/comments')
            ->assertSee('data-comment-open', false)
            ->assertSee('data-comment-body="'.e($long).'"', false)
            ->assertSee(__('admin.comments.continue'))
            ->assertSee('id="comment-modal"', false);

        $this->assertSame(1, substr_count($this->get('/admin/comments')->getContent(), 'data-comment-open'));
    }

    public function test_the_excerpt_is_shorter_than_a_long_comment_and_short_ones_are_not_long(): void
    {
        $long = Comment::factory()->make(['body' => str_repeat('آ', 300)]);
        $short = Comment::factory()->make(['body' => 'سلام']);

        $this->assertTrue($long->isLong());
        $this->assertSame(140, mb_strlen($long->excerpt()));
        $this->assertFalse($short->isLong());
        $this->assertSame('سلام', $short->excerpt());
    }
}
