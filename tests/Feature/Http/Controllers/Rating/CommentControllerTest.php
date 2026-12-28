<?php

namespace Tests\Feature\Http\Controllers\Rating;

use Tests\TestCase;
use App\Models\User;
use App\Models\Comment;
use App\Models\Chapter;

class CommentControllerTest extends TestCase
{
    public function testIgnoreDeletedUserComments(): void
    {
        $user = User::factory()->create(['name' => 'OnlyDeletedCommentUser']);
        Comment::factory()->user($user)
            ->commentable(Chapter::factory()->create())
            ->create()
            ->delete();

        $response = $this->get(route('comments_top.index'));

        $response->assertOk()
            ->assertDontSeeText($user->name);
    }

    public function testIndex(): void
    {
        $userWithComments = User::factory()->create();
        Comment::factory()->user($userWithComments)
            ->commentable(Chapter::factory()->create())
            ->create();
        $userWithoutComments = User::factory()->create(['name' => 'UserWithoutComment']);

        $response = $this->get(route('comments_top.index'));

        $response->assertOk();
        $response->assertSeeText($userWithComments->name);
        $response->assertDontSeeText($userWithoutComments->name);
    }
}
