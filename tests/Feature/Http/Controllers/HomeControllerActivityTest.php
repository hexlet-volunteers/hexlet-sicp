<?php

namespace Tests\Feature\Http\Controllers;

use App\Helpers\ChapterHelper;
use App\Models\Activity;
use App\Models\Chapter;
use App\Models\ChapterMember;
use App\Models\Exercise;
use App\Services\ActivityService;
use Database\Seeders\ChaptersTableSeeder;
use Database\Seeders\ExercisesTableSeeder;
use Symfony\Component\DomCrawler\Crawler;
use Tests\ControllerTestCase;

class HomeControllerActivityTest extends ControllerTestCase
{
    public function testHomeRendersWithCompletedExerciseActivity(): void
    {
        $this->seed([
            ChaptersTableSeeder::class,
            ExercisesTableSeeder::class,
        ]);

        $exercise = Exercise::first();

        $activityService = new ActivityService();
        $activityService->logCompletedExercise($this->user, $exercise);

        $response = $this->actingAs($this->user)->get(route('home'));

        $response->assertOk();
    }

    public function testHomeRendersWithChapterMemberFinishedActivity(): void
    {
        $this->seed([
            ChaptersTableSeeder::class,
        ]);

        $chapter = Chapter::where(['path' => '1.1.1'])->firstOrFail();
        $chapterMember = ChapterMember::factory()->user($this->user)->chapter($chapter)->create();

        $activityService = new ActivityService();
        $activityService->logChapterMemberFinished($chapterMember);

        $response = $this->actingAs($this->user)->get(route('home'));

        $response->assertOk();
        $response->assertSeeText(__('activitylog.action_chapter_member_finished'));

        $page = new Crawler($response->getContent());
        $chapterUrl = route('chapters.show', $chapter);
        $link = $page->filter("a[href='{$chapterUrl}']");

        $this->assertCount(1, $link);
        $this->assertSame(ChapterHelper::fullChapterName($chapter->path), $link->text());
    }

    public function testHomeRendersWithMultipleChaptersAddedActivity(): void
    {
        $chapters = ['1.1.1', '1.1.2'];
        $activity = activity()
            ->causedBy($this->user)
            ->performedOn($this->user)
            ->withProperties(['chapters' => $chapters, 'count' => 2])
            ->log(ActivityService::ACTIVITY_MULTIPLE_CHAPTERS_ADDED);

        $this->assertInstanceOf(Activity::class, $activity);

        $response = $this->actingAs($this->user)->get(route('home'));

        $response->assertOk();
        $response->assertSeeText(trans_choice('activitylog.action_multiple_chapters_added', 2));

        $page = new Crawler($response->getContent());
        $links = $page->filter("#collapseExp{$activity->id} a");
        $this->assertCount(2, $links);
        foreach ($chapters as $index => $path) {
            $link = $links->eq($index);
            $this->assertSame(ChapterHelper::getChapterOriginLinkForNumber($path), $link->attr('href'));
            $this->assertSame(ChapterHelper::fullChapterName($path), $link->text());
        }
    }
}
