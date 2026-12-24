<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Chapter;
use App\Models\Comment;
use App\Models\Exercise;
use App\Models\User;
use Database\Seeders\ChaptersTableSeeder;
use Database\Seeders\ExercisesTableSeeder;
use Database\Seeders\UsersTableSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Qameta\Allure\Attribute\DisplayName;
use Qameta\Allure\Attribute\Feature;
use Tests\ControllerTestCase;

#[Feature('Комментарии')]
class CommentControllerTest extends ControllerTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        $this->seed([
            ChaptersTableSeeder::class,
            ExercisesTableSeeder::class,
            UsersTableSeeder::class,
        ]);

        $this->actingAs($this->user);
    }

    #[DisplayName('Страница последних комментариев открывается')]
    public function testIndex(): void
    {
        $response = $this->get(route('comments.index'));

        $response->assertOk();
    }

    #[DisplayName('Страница главы или упражнения с комментарием открывается')]
    #[DataProvider('dataCommentable')]
    public function testShow(string $commentableClass): void
    {
        /** @var Exercise|Chapter $commentableClass */
        $commentable = $commentableClass::first();
        $this->createComment($this->user, $commentable);

        $route = $this->getModelActionRoute('show', $commentable);

        $response = $this->get($route);
        $response->assertOk();
    }

    #[DisplayName('Пользователь может оставить комментарий')]
    #[DataProvider('dataCommentable')]
    public function testStore(string $commentableClass): void
    {
        /** @var Exercise|Chapter $commentableClass */
        $commentable = $commentableClass::first();
        $user = $this->user;

        $commentData = [
            'content' => $this->faker->text,
            'user_id' => $user->id,
            'commentable_id' => $commentable->id,
            'commentable_type' => $commentable::class,
        ];
        $response = $this->post(route('comments.store'), $commentData);

        $response->assertSessionDoesntHaveErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('comments', $commentData);
    }

    #[DisplayName('Пользователь может отредактировать свой комментарий')]
    #[DataProvider('dataCommentable')]
    public function testUpdate(string $commentableClass): void
    {
        /** @var Exercise|Chapter $commentableClass */
        $commentable = $commentableClass::first();

        $comment = $this->createComment($this->user, $commentable);

        $commentData = [
            'content' => $this->faker->text,
            'user_id' => $this->user->id,
            'commentable_id' => $commentable->id,
            'commentable_type' => $commentable::class,
        ];
        $response = $this->put(
            route('comments.update', ['comment' => $comment]),
            $commentData
        );

        $response->assertSessionDoesntHaveErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('comments', array_merge($commentData, ['id' => $comment->id]));

        $this->assertDatabaseHas('activity_log', [
            'properties->comment->content' => $commentData['content'],
        ]);
    }

    #[DisplayName('Пользователь может удалить свой комментарий')]
    #[DataProvider('dataCommentable')]
    public function testDestroy(string $commentableClass): void
    {
        /** @var Exercise|Chapter $commentableClass */
        $commentable = $commentableClass::first();

        $comment = $this->createComment($this->user, $commentable);
        $commentData = $comment->only('id', 'user_id', 'content', 'deleted_at');

        $response = $this->delete(
            route('comments.destroy', compact('comment'))
        );

        $response->assertSessionDoesntHaveErrors();
        $response->assertRedirect();

        $this->assertDatabaseMissing('comments', $commentData);
    }

    #[DisplayName('Пользователь может ответить на комментарий')]
    public function testStoreReplySavesParent(): void
    {
        $chapter = Chapter::first();
        $parent = $this->createComment($this->user, $chapter);

        $response = $this->post(route('comments.store'), [
            'content' => 'reply',
            'commentable_id' => $chapter->id,
            'commentable_type' => $chapter::class,
            'parent_id' => $parent->id,
        ]);

        $response->assertSessionDoesntHaveErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('comments', [
            'content' => 'reply',
            'parent_id' => $parent->id,
            'user_id' => $this->user->id,
        ]);
    }

    #[DisplayName('Нельзя ответить на комментарий из другого обсуждения')]
    public function testStoreReplyToCommentFromAnotherDiscussionFails(): void
    {
        $this->withExceptionHandling();
        [$chapter, $otherChapter] = Chapter::take(2)->get();
        $parent = $this->createComment($this->user, $otherChapter);

        $response = $this->post(route('comments.store'), [
            'content' => 'reply',
            'commentable_id' => $chapter->id,
            'commentable_type' => $chapter::class,
            'parent_id' => $parent->id,
        ]);

        $response->assertSessionHasErrors([
            'parent_id' => __('validation.comment.parent_id.different_discussion'),
        ]);

        $this->assertDatabaseMissing('comments', ['content' => 'reply']);
    }

    #[DisplayName('Нельзя оставить комментарий к несуществующей главе')]
    public function testStoreForMissingCommentableFails(): void
    {
        $this->withExceptionHandling();

        $response = $this->post(route('comments.store'), [
            'content' => 'orphan',
            'commentable_id' => Chapter::max('id') + 1,
            'commentable_type' => Chapter::class,
        ]);

        $response->assertSessionHasErrors([
            'commentable_id' => __('validation.custom.commentable_id.exists'),
        ]);

        $this->assertDatabaseMissing('comments', ['content' => 'orphan']);
    }

    #[DisplayName('Гость не может оставить комментарий')]
    public function testStoreByGuestIsForbidden(): void
    {
        $this->withExceptionHandling();
        auth()->logout();
        $chapter = Chapter::first();

        $response = $this->post(route('comments.store'), [
            'content' => 'guest',
            'commentable_id' => $chapter->id,
            'commentable_type' => $chapter::class,
        ]);

        $response->assertForbidden();

        $this->assertDatabaseMissing('comments', ['content' => 'guest']);
    }

    #[DisplayName('Нельзя перенести комментарий в другое обсуждение')]
    public function testUpdateCannotMoveCommentToAnotherDiscussion(): void
    {
        $this->withExceptionHandling();
        [$chapter, $otherChapter] = Chapter::take(2)->get();
        $comment = $this->createComment($this->user, $chapter);

        $response = $this->put(route('comments.update', $comment), [
            'content' => 'moved',
            'commentable_id' => $otherChapter->id,
            'commentable_type' => $otherChapter::class,
        ]);

        $response->assertSessionHasErrors([
            'commentable_id' => __('validation.comment.commentable_id.cannot_change'),
        ]);

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'commentable_id' => $chapter->id,
            'content' => $comment->content,
        ]);
    }

    #[DisplayName('Пользователь не может отредактировать чужой комментарий')]
    public function testUpdateOfForeignCommentIsForbidden(): void
    {
        $this->withExceptionHandling();
        $chapter = Chapter::first();
        $comment = $this->createComment(User::factory()->create(), $chapter);

        $response = $this->put(route('comments.update', $comment), [
            'content' => 'hijacked',
            'commentable_id' => $chapter->id,
            'commentable_type' => $chapter::class,
        ]);

        $response->assertForbidden();

        $this->assertDatabaseHas('comments', ['id' => $comment->id, 'content' => $comment->content]);
    }

    #[DisplayName('Пользователь не может удалить чужой комментарий')]
    public function testDestroyOfForeignCommentIsForbidden(): void
    {
        $this->withExceptionHandling();
        $comment = $this->createComment(User::factory()->create(), Chapter::first());

        $response = $this->delete(route('comments.destroy', $comment));

        $response->assertForbidden();

        $this->assertNotSoftDeleted($comment);
    }

    /**
     * @param class-string<Chapter|Exercise> $commentableClass
     */
    #[DisplayName('HTML из комментария не выполняется на странице главы или упражнения')]
    #[DataProvider('dataCommentable')]
    public function testCommentHtmlIsEscapedInDiscussion(string $commentableClass): void
    {
        auth()->logout();
        $commentable = $commentableClass::first();
        $this->createHtmlComment($commentable);

        $this->assertCommentHtmlIsEscaped($this->get($this->getModelActionRoute('show', $commentable)));
    }

    #[DisplayName('HTML из комментария не выполняется на главной и в последних комментариях')]
    #[DataProvider('dataLatestCommentsPages')]
    public function testCommentHtmlIsEscapedInLatestComments(string $routeName): void
    {
        $this->createHtmlComment(Chapter::first());

        $this->assertCommentHtmlIsEscaped($this->get(route($routeName)));
    }

    #[DisplayName('HTML из комментария не выполняется на странице комментариев пользователя')]
    public function testCommentHtmlIsEscapedInUserComments(): void
    {
        $this->createHtmlComment(Chapter::first());

        $this->assertCommentHtmlIsEscaped($this->get(route('users.comments.index', $this->user)));
    }

    public static function dataLatestCommentsPages(): array
    {
        return [
            'latest comments' => ['comments.index'],
            'home' => ['home'],
        ];
    }

    public static function dataCommentable(): array
    {
        return [
            'test with chapter'  => [Chapter::class],
            'test with exercise' => [Exercise::class],
        ];
    }

    private function getModelActionRoute(string $action, Model $model): string
    {
        $routesGroup = $model->getTable();
        return route("{$routesGroup}.{$action}", [
            Str::singular($routesGroup) => $model,
        ]);
    }

    private function createHtmlComment(Model $commentable): void
    {
        Comment::factory()
            ->user($this->user)
            ->commentable($commentable)
            ->create(['content' => '**bold** <script>alert(1)</script>']);
    }

    private function assertCommentHtmlIsEscaped(TestResponse $response): void
    {
        $response->assertSee('<strong>bold</strong> &lt;script&gt;alert(1)&lt;/script&gt;', false);
        $response->assertDontSee('<script>alert(1)</script>', false);
    }

    private function createComment(User $user, Model $commentable): Comment
    {
        return Comment::factory()->create([
            'user_id' => $user,
            'commentable_id' => $commentable,
            'commentable_type' => $commentable::class,
        ]);
    }
}
