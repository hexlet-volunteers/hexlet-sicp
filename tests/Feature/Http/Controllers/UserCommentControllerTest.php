<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Chapter;
use App\Models\Comment;
use App\Models\Exercise;
use Database\Seeders\ChaptersTableSeeder;
use Database\Seeders\ExercisesTableSeeder;
use PHPUnit\Framework\Attributes\DataProvider;
use Qameta\Allure\Attribute\DisplayName;
use Qameta\Allure\Attribute\Feature;
use Tests\ControllerTestCase;

#[Feature('Комментарии')]
class UserCommentControllerTest extends ControllerTestCase
{
    #[DisplayName('Страница с комментариями пользователя доступна')]
    public function testUserCommentIndex(): void
    {
        $response = $this->get(route('users.comments.index', $this->user));

        $response->assertOk();
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function localeProvider(): array
    {
        return [
            'ru' => ['ru', 'Упражнение', 'Глава'],
            'en' => ['en', 'Exercise', 'Chapter'],
        ];
    }

    #[DisplayName('На странице комментариев пользователя нет незаполненных подстановок перевода')]
    #[DataProvider('localeProvider')]
    public function testUserCommentIndexHasNoTranslationPlaceholders(
        string $locale,
        string $exerciseLabel,
        string $chapterLabel,
    ): void {
        $this->seed([
            ChaptersTableSeeder::class,
            ExercisesTableSeeder::class,
        ]);
        $chapter = Chapter::first();
        $exercise = Exercise::first();
        Comment::factory()->user($this->user)->commentable($chapter)->create();
        Comment::factory()->user($this->user)->commentable($exercise)->create();
        app()->setLocale($locale);

        $response = $this->get(route('users.comments.index', $this->user));

        $response->assertOk();
        $response->assertDontSee(':exercise');
        $response->assertDontSee(':chapter');
        $response->assertSee("title=\"{$exerciseLabel} {$exercise->path}\"", false);
        $response->assertSee("title=\"{$chapterLabel} {$chapter->path}\"", false);
    }
}
