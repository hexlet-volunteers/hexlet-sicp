<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Comment;
use App\Models\Exercise;
use App\Models\ExerciseMember;
use App\Models\User;
use Database\Seeders\ChaptersTableSeeder;
use Database\Seeders\ExercisesTableSeeder;
use Qameta\Allure\Attribute\DisplayName;
use Qameta\Allure\Attribute\Feature;
use Tests\ControllerTestCase;

#[Feature('Упражнения')]
class ExerciseControllerTest extends ControllerTestCase
{
    private Exercise $exercise;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            ChaptersTableSeeder::class,
            ExercisesTableSeeder::class,
        ]);

        $exercise = Exercise::first();
        $exercise->comments()->saveMany(
            Comment::factory()
                ->count(5)
                ->user($this->user)
                ->commentable($exercise)
                ->make()
        );

        $this->exercise = $exercise;

        $this->actingAs($this->user);
    }

    #[DisplayName('Список упражнений доступен')]
    public function testIndex(): void
    {
        $response = $this->get(route('exercises.index'));
        $response->assertOk();
    }

    #[DisplayName('На странице упражнения есть ссылки на соседние упражнения')]
    public function testShowLinksToAdjacentExercises(): void
    {
        [$previous, $exercise, $next] = Exercise::orderBy('id')->take(3)->get();

        $this->get(route('exercises.show', $exercise))->assertSeeInOrder([
            'href="' . route('exercises.show', $previous) . '"',
            'bi-arrow-left',
            'href="' . route('exercises.show', $next) . '"',
            'bi-arrow-right',
        ], false);
    }

    #[DisplayName('У первого упражнения нет ссылки назад, у последнего нет ссылки вперёд')]
    public function testShowHidesLinkBeforeFirstAndAfterLastExercise(): void
    {
        $this->get(route('exercises.show', Exercise::orderBy('id')->firstOrFail()))
            ->assertDontSee('bi-arrow-left')
            ->assertSee('bi-arrow-right');

        $this->get(route('exercises.show', Exercise::orderByDesc('id')->firstOrFail()))
            ->assertSee('bi-arrow-left')
            ->assertDontSee('bi-arrow-right');
    }

    #[DisplayName('На странице упражнения видно, кто его выполнил')]
    public function testShowListsUsersWhoCompletedExercise(): void
    {
        $finisher = User::factory()->create(['name' => 'Zebediah Quux']);
        ExerciseMember::factory()->user($finisher)->exercise($this->exercise)->create();

        $this->get(route('exercises.show', $this->exercise))
            ->assertSeeInOrder([
                'id="modal-completed-by"',
                '<a href="' . route('users.show', $finisher) . '">Zebediah Quux</a>',
            ], false)
            ->assertDontSee(__('exercise.show.nobody_completed'));
    }

    #[DisplayName('На странице упражнения написано, что его ещё никто не выполнил')]
    public function testShowTellsWhenNobodyCompletedExercise(): void
    {
        $this->get(route('exercises.show', $this->exercise))
            ->assertSee(__('exercise.show.nobody_completed'))
            ->assertDontSee('id="modal-completed-by"', false);
    }

    #[DisplayName('Страница упражнения доступна')]
    public function testShow(): void
    {
        $response = $this->get(route('exercises.show', $this->exercise));
        $response->assertOk();
    }

    public function testShowRejectsInvalidExerciseIds(): void
    {
        $this->withExceptionHandling()
            ->get(route('api.exercises.show', ['exercise' => 'abc']))
            ->assertNotFound();

        $this->get(route('api.exercises.show', ['exercise' => '9223372036854775808']))
            ->assertNotFound();

        $this->get(route('api.exercises.show', ['exercise' => '1,2']))
            ->assertNotFound();
    }
}
