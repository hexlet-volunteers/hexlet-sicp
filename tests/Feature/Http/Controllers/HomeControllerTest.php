<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Chapter;
use App\Models\ChapterMember;
use App\Models\Comment;
use App\Models\Exercise;
use App\Models\ExerciseMember;
use Database\Seeders\ChaptersTableSeeder;
use Database\Seeders\ExercisesTableSeeder;
use PHPUnit\Framework\Attributes\DataProvider;
use Qameta\Allure\Attribute\DisplayName;
use Qameta\Allure\Attribute\Feature;
use Tests\ControllerTestCase;

#[Feature('Главная страница')]
class HomeControllerTest extends ControllerTestCase
{
    #[DisplayName('Открытие главной страницы')]
    public function testIndex(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
    }

    #[DisplayName('На главной странице нет ссылки на dev-логин')]
    public function testNotSeeDevLogin(): void
    {
        $response = $this->get(route('home'));

        $response->assertDontSee(
            route('auth.dev-login')
        );
    }

    #[DisplayName('Удалённый комментарий не показывается на главной странице')]
    public function testLogItemsDoesNotIncludeDeletedSubjects(): void
    {
        $this->seed([
            ChaptersTableSeeder::class,
            ExercisesTableSeeder::class,
        ]);

        $this->actingAs($this->user);

        /** @var Comment $comment */
        $comment = Comment::factory()
            ->user($this->user)
            ->commentable(Exercise::first())
            ->create();

        $comment->delete();

        $response = $this->get(route('home'));
        $response->assertDontSee($comment->content);
    }

    #[DisplayName('Статистика на главной странице фильтруется по периоду')]
    #[DataProvider('dataStatisticFilters')]
    public function testStatisticIsFilteredByPeriod(
        string $filter,
        string $activeFilter,
        int $chaptersCount,
        int $exercisesCount
    ): void {
        $this->seed([
            ChaptersTableSeeder::class,
            ExercisesTableSeeder::class,
        ]);
        [$firstChapter, $secondChapter, $thirdChapter] = Chapter::take(3)->get();
        [$firstExercise, $secondExercise] = Exercise::take(2)->get();
        $chapterMembers = ChapterMember::factory()->user($this->user);
        $chapterMembers->chapter($firstChapter)->create();
        $chapterMembers->chapter($secondChapter)->create(['created_at' => now()->subWeeks(2)]);
        $chapterMembers->chapter($thirdChapter)->create(['created_at' => now()->subMonths(2)]);
        $exerciseMembers = ExerciseMember::factory()->user($this->user);
        $exerciseMembers->exercise($firstExercise)->create();
        $exerciseMembers->exercise($secondExercise)->create(['created_at' => now()->subMonths(2)]);

        $this->actingAs($this->user)
            ->get(route('home', ['filter' => $filter]))
            ->assertViewHas('statisticTable', [
                'countChapterMember' => $chaptersCount,
                'countCompletedExercise' => $exercisesCount,
                'filterForQuery' => $activeFilter,
            ]);
    }

    public static function dataStatisticFilters(): array
    {
        return [
            'all time' => ['all', 'all', 3, 2],
            'month' => ['month', 'month', 2, 1],
            'week' => ['week', 'week', 1, 1],
            'unknown filter falls back to all time' => ['year', 'all', 3, 2],
        ];
    }
}
