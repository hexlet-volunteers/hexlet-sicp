<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Comment;
use App\Models\Exercise;
use App\Models\ExerciseMember;
use App\Models\User;
use Database\Seeders\ChaptersTableSeeder;
use Database\Seeders\ExercisesTableSeeder;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\ControllerTestCase;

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

    public function testIndex(): void
    {
        $response = $this->get(route('exercises.index'));
        $response->assertOk();
    }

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

    public function testShowHidesLinkBeforeFirstAndAfterLastExercise(): void
    {
        $this->get(route('exercises.show', Exercise::orderBy('id')->firstOrFail()))
            ->assertDontSee('bi-arrow-left')
            ->assertSee('bi-arrow-right');

        $this->get(route('exercises.show', Exercise::orderByDesc('id')->firstOrFail()))
            ->assertSee('bi-arrow-left')
            ->assertDontSee('bi-arrow-right');
    }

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

    public function testShowTellsWhenNobodyCompletedExercise(): void
    {
        $this->get(route('exercises.show', $this->exercise))
            ->assertSee(__('exercise.show.nobody_completed'))
            ->assertDontSee('id="modal-completed-by"', false);
    }

    public function testShow(): void
    {
        $response = $this->get(route('exercises.show', $this->exercise));
        $response->assertOk();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function localeProvider(): array
    {
        return [
            'ru' => ['ru', 'Упражнение'],
            'en' => ['en', 'Exercise'],
        ];
    }

    #[DataProvider('localeProvider')]
    public function testIndexHasNoTranslationPlaceholders(string $locale, string $label): void
    {
        app()->setLocale($locale);

        $response = $this->get(route('exercises.index'));

        $response->assertOk();
        $response->assertDontSee(':exercise');
        $response->assertSee("title=\"{$label} {$this->exercise->path}\"", false);
    }

    #[DataProvider('localeProvider')]
    public function testShowHasNoTranslationPlaceholders(string $locale, string $label): void
    {
        app()->setLocale($locale);
        $exercise = $this->exercise;

        $response = $this->get(route('exercises.show', $exercise));

        $response->assertOk();
        $response->assertDontSee(':exercise');
        $response->assertSee("{$label} {$exercise->getFullTitle()} " . __('exercise.show.description'));
    }
}
