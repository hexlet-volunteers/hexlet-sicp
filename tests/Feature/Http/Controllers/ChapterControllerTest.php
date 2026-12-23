<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Chapter;
use App\Models\Comment;
use Database\Seeders\ChaptersTableSeeder;
use Database\Seeders\UsersTableSeeder;
use Tests\ControllerTestCase;

class ChapterControllerTest extends ControllerTestCase
{
    private Chapter $chapter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            ChaptersTableSeeder::class,
            UsersTableSeeder::class,
        ]);

        $chapter = Chapter::first();
        $chapter->comments()->saveMany(
            Comment::factory()
                ->count(5)
                ->user($this->user)
                ->commentable($chapter)
                ->make()
        );

        $this->chapter = $chapter;
    }

    public function testIndex(): void
    {
        $response = $this->get(route('chapters.index'));

        $response->assertOk();
    }

    public function testShow(): void
    {
        $response = $this->get(route('chapters.show', $this->chapter));

        $response->assertOk();
    }

    public function testShowLinksToAdjacentChapters(): void
    {
        [$previous, $chapter, $next] = Chapter::whereIn('path', ['1.1.1', '1.1.2', '1.1.3'])->orderBy('path')->get();

        $this->get(route('chapters.show', $chapter))->assertSeeInOrder([
            'href="' . route('chapters.show', $previous) . '"',
            'Previous chapter',
            'href="' . route('chapters.show', $next) . '"',
            'Next chapter',
        ], false);
    }

    public function testShowHidesLinkBeforeFirstAndAfterLastChapter(): void
    {
        $this->get(route('chapters.show', Chapter::orderBy('id')->firstOrFail()))
            ->assertDontSee('Previous chapter')
            ->assertSee('Next chapter');

        $this->get(route('chapters.show', Chapter::orderByDesc('id')->firstOrFail()))
            ->assertSee('Previous chapter')
            ->assertDontSee('Next chapter');
    }
}
