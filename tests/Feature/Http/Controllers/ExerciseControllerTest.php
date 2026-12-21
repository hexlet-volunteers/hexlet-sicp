<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Comment;
use App\Models\Exercise;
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
