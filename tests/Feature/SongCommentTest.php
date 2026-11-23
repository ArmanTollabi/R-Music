<?php

namespace Tests\Feature;

use App\Enums\CommentStatus;
use App\Enums\Role;
use App\Models\Comment;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SongCommentTest extends TestCase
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

    public function test_guest_sees_login_button_and_cannot_post(): void
    {
        $song = Song::factory()->create();

        $this->get(route('songs.show', $song))->assertOk()->assertSee(__('site.comments.login_text'));
        $this->postJson(route('songs.comments.store', $song), ['body' => 'سلام'])->assertUnauthorized();
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_regular_user_comment_is_pending_and_visible_only_to_owner(): void
    {
        $song = Song::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('songs.comments.store', $song), ['body' => 'کامنت آزمایشی من'])
            ->assertCreated()
            ->assertJsonPath('approved', false)
            ->assertJsonPath('message', __('site.comments.pending_notice'));

        $comment = Comment::firstOrFail();
        $this->assertSame(CommentStatus::Pending, $comment->status);

        $this->get(route('songs.show', $song))->assertSee('کامنت آزمایشی من')->assertSee(__('site.comments.pending_badge'));

        auth()->logout();
        $this->get(route('songs.show', $song))->assertDontSee('کامنت آزمایشی من');
        $this->actingAs(User::factory()->create())->get(route('songs.show', $song))->assertDontSee('کامنت آزمایشی من');
    }

    public function test_staff_comment_is_published_immediately(): void
    {
        $song = Song::factory()->create();

        $this->actingAs($this->staff())->postJson(route('songs.comments.store', $song), ['body' => 'پیام نویسنده'])
            ->assertCreated()->assertJsonPath('approved', true);

        $this->assertSame(CommentStatus::Approved, Comment::firstOrFail()->status);

        auth()->logout();
        $this->get(route('songs.show', $song))->assertSee('پیام نویسنده');
    }

    public function test_validation_rules(): void
    {
        $song = Song::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('songs.comments.store', $song), ['body' => ''])->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->actingAs($user)->postJson(route('songs.comments.store', $song), ['body' => 'ا'])->assertUnprocessable();
        $this->actingAs($user)->postJson(route('songs.comments.store', $song), ['body' => str_repeat('ا', 1001)])->assertUnprocessable();
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_unpublished_song_rejects_comments(): void
    {
        $song = Song::factory()->create(['published_at' => now()->addDay()]);

        $this->actingAs(User::factory()->create())->postJson(route('songs.comments.store', $song), ['body' => 'سلام'])->assertNotFound();
    }

    public function test_reply_goes_under_root_comment_and_flattens_nested_replies(): void
    {
        $song = Song::factory()->create();
        $root = Comment::factory()->approved()->create(['song_id' => $song->id, 'body' => 'کامنت اصلی']);
        $reply = Comment::factory()->approved()->replyTo($root)->create(['body' => 'پاسخ اول']);
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('songs.comments.store', $song), ['body' => 'پاسخ به پاسخ', 'parent_id' => $reply->id])
            ->assertCreated()->assertJsonPath('parent_id', $root->id);

        $this->assertSame($root->id, Comment::latest('id')->first()->parent_id);
        $this->get(route('songs.show', $song))->assertSee('کامنت اصلی')->assertSee('پاسخ اول');
    }

    public function test_parent_must_belong_to_same_song(): void
    {
        $song = Song::factory()->create();
        $other = Comment::factory()->approved()->create();

        $this->actingAs(User::factory()->create())
            ->postJson(route('songs.comments.store', $song), ['body' => 'سلام', 'parent_id' => $other->id])
            ->assertUnprocessable()->assertJsonValidationErrors('parent_id');
    }

    public function test_cannot_reply_to_someone_elses_pending_comment(): void
    {
        $song = Song::factory()->create();
        $pending = Comment::factory()->create(['song_id' => $song->id]);

        $this->actingAs(User::factory()->create())
            ->postJson(route('songs.comments.store', $song), ['body' => 'سلام', 'parent_id' => $pending->id])
            ->assertForbidden();
    }

    public function test_comments_are_paginated_and_html_is_escaped(): void
    {
        $song = Song::factory()->create();
        Comment::factory()->approved()->count(12)->create(['song_id' => $song->id]);
        Comment::factory()->approved()->create(['song_id' => $song->id, 'body' => '<script>alert(1)</script>']);

        $this->get(route('songs.show', $song))->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('comments=2', false);
        $this->get(route('songs.show', $song).'?comments=2')->assertOk();
    }

    public function test_logged_in_user_gets_reply_template_and_slot_under_each_root_comment(): void
    {
        $song = Song::factory()->create();
        $root = Comment::factory()->approved()->create(['song_id' => $song->id]);
        Comment::factory()->approved()->replyTo($root)->count(3)->create();

        $this->get(route('songs.show', $song))->assertDontSee('data-reply-template', false);

        $this->actingAs(User::factory()->create())->get(route('songs.show', $song))
            ->assertOk()
            ->assertSee('data-reply-template', false)
            ->assertSee('data-comment-reply-slot="'.$root->id.'"', false)
            ->assertSee('data-comment-reply="'.$root->id.'"', false);
    }

    public function test_counter_counts_approved_comments_and_replies_but_not_pending(): void
    {
        $song = Song::factory()->create();
        $root = Comment::factory()->approved()->create(['song_id' => $song->id]);
        Comment::factory()->approved()->replyTo($root)->count(2)->create();
        Comment::factory()->create(['song_id' => $song->id]); // در انتظار
        $mine = User::factory()->create();
        Comment::factory()->create(['song_id' => $song->id, 'user_id' => $mine->id]); // در انتظارِ خودِ کاربر
        Comment::factory()->approved()->create(); // آهنگ دیگر

        $expected = '<span class="comments__count" data-comments-count>'.\App\Support\Persian::digits(3).'</span>';

        $this->get(route('songs.show', $song))->assertSee($expected, false);
        $this->actingAs($mine)->get(route('songs.show', $song))
            ->assertSee($expected, false)
            ->assertSee(__('site.comments.pending_badge')); // خودش می‌بیندش ولی شمرده نمی‌شود
    }
}
