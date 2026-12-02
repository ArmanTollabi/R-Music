<?php

namespace Tests\Unit;

use App\Enums\CommentStatus;
use App\Enums\Role;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Song;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PoliciesTest extends TestCase
{
    private function userWith(Role $role, int $id): User
    {
        $user = new User();
        $user->forceFill(['id' => $id, 'role' => $role->value]);

        return $user;
    }

    private function comment(int $ownerId, CommentStatus $status): Comment
    {
        $comment = new Comment();
        $comment->forceFill(['user_id' => $ownerId, 'status' => $status->value]);

        return $comment;
    }

    public function test_only_staff_can_create_and_update_content(): void
    {
        $user = $this->userWith(Role::User, 1);
        $author = $this->userWith(Role::Author, 2);

        foreach ([Song::class, Artist::class, Category::class] as $model) {
            $this->assertFalse(Gate::forUser($user)->allows('create', $model));
            $this->assertTrue(Gate::forUser($author)->allows('create', $model));
            $this->assertFalse(Gate::forUser($user)->allows('update', new $model()));
            $this->assertTrue(Gate::forUser($author)->allows('update', new $model()));
        }
    }

    public function test_only_creator_can_delete_content(): void
    {
        $author = $this->userWith(Role::Author, 2);
        $creator = $this->userWith(Role::Creator, 3);

        foreach ([Song::class, Artist::class, Category::class] as $model) {
            $this->assertFalse(Gate::forUser($author)->allows('delete', new $model()));
            $this->assertTrue(Gate::forUser($creator)->allows('delete', new $model()));
        }
    }

    public function test_draft_song_is_visible_only_to_staff(): void
    {
        $draft = new Song();
        $published = new Song();
        $published->forceFill(['published_at' => '2020-01-01 00:00:00']);

        $this->assertFalse(Gate::forUser(null)->allows('view', $draft));
        $this->assertFalse(Gate::forUser($this->userWith(Role::User, 1))->allows('view', $draft));
        $this->assertTrue(Gate::forUser($this->userWith(Role::Author, 2))->allows('view', $draft));
        $this->assertTrue(Gate::forUser(null)->allows('view', $published));
    }

    public function test_pending_comment_is_visible_only_to_owner_and_staff(): void
    {
        $pending = $this->comment(10, CommentStatus::Pending);
        $approved = $this->comment(10, CommentStatus::Approved);

        $this->assertTrue(Gate::forUser(null)->allows('view', $approved));
        $this->assertFalse(Gate::forUser(null)->allows('view', $pending));
        $this->assertTrue(Gate::forUser($this->userWith(Role::User, 10))->allows('view', $pending));
        $this->assertFalse(Gate::forUser($this->userWith(Role::User, 11))->allows('view', $pending));
        $this->assertTrue(Gate::forUser($this->userWith(Role::Author, 2))->allows('view', $pending));
    }

    public function test_comment_moderation_edit_and_delete_rules(): void
    {
        $user = $this->userWith(Role::User, 10);
        $author = $this->userWith(Role::Author, 2);
        $creator = $this->userWith(Role::Creator, 3);

        $othersApproved = $this->comment(99, CommentStatus::Approved);
        $othersPending = $this->comment(99, CommentStatus::Pending);
        $authorsOwn = $this->comment(2, CommentStatus::Approved);

        $this->assertFalse(Gate::forUser($user)->allows('moderate', $othersPending));
        $this->assertTrue(Gate::forUser($author)->allows('moderate', $othersPending));

        $this->assertTrue(Gate::forUser($author)->allows('update', $othersApproved));
        $this->assertFalse(Gate::forUser($author)->allows('update', $othersPending));
        $this->assertFalse(Gate::forUser($user)->allows('update', $othersApproved));

        $this->assertFalse(Gate::forUser($author)->allows('delete', $othersApproved));
        $this->assertTrue(Gate::forUser($author)->allows('delete', $authorsOwn));
        $this->assertTrue(Gate::forUser($creator)->allows('delete', $othersApproved));
    }

    public function test_user_management_rules(): void
    {
        $user = $this->userWith(Role::User, 1);
        $author = $this->userWith(Role::Author, 2);
        $creator = $this->userWith(Role::Creator, 3);
        $other = $this->userWith(Role::User, 4);

        $this->assertFalse(Gate::forUser($user)->allows('viewAny', User::class));
        $this->assertTrue(Gate::forUser($author)->allows('viewAny', User::class));

        $this->assertFalse(Gate::forUser($author)->allows('update', $other));
        $this->assertTrue(Gate::forUser($author)->allows('update', $author));
        $this->assertTrue(Gate::forUser($creator)->allows('update', $other));

        $this->assertFalse(Gate::forUser($author)->allows('updateRole', $author));
        $this->assertFalse(Gate::forUser($creator)->allows('updateRole', $creator));
        $this->assertTrue(Gate::forUser($creator)->allows('updateRole', $other));

        $this->assertFalse(Gate::forUser($author)->allows('updateEmail', $author));
        $this->assertTrue(Gate::forUser($creator)->allows('updateEmail', $other));

        $this->assertFalse(Gate::forUser($author)->allows('create', User::class));
        $this->assertTrue(Gate::forUser($creator)->allows('create', User::class));
        $this->assertFalse(Gate::forUser($creator)->allows('delete', $creator));
        $this->assertTrue(Gate::forUser($creator)->allows('delete', $other));
    }

    public function test_admin_panel_and_stats_access(): void
    {
        $user = $this->userWith(Role::User, 1);
        $author = $this->userWith(Role::Author, 2);
        $creator = $this->userWith(Role::Creator, 3);

        $this->assertFalse(Gate::forUser($user)->allows('accessAdmin', User::class));
        $this->assertTrue(Gate::forUser($author)->allows('accessAdmin', User::class));
        $this->assertFalse(Gate::forUser($author)->allows('viewStats', User::class));
        $this->assertTrue(Gate::forUser($creator)->allows('viewStats', User::class));
    }

    public function test_guest_cannot_like_a_song(): void
    {
        $this->assertFalse(Gate::forUser(null)->allows('like', new Song()));
        $this->assertTrue(Gate::forUser($this->userWith(Role::User, 1))->allows('like', new Song()));
    }
}
