<?php

namespace Tests\Feature\Http\Controllers\Chapter;

use App\Models\Chapter;
use App\Models\ChapterMember;
use App\Models\User;
use App\Services\ActivityService;
use Database\Seeders\ChaptersTableSeeder;
use Tests\TestCase;

class ChapterMemberControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            ChaptersTableSeeder::class,
        ]);
    }

    public function testGuestCantSeeFinishButton(): void
    {
        $chapter = Chapter::wherePath('1.1.1')->firstOrFail();

        $response = $this->get(route('chapters.show', $chapter));

        $response->assertOk();
        $response->assertDontSeeText(__('chapter.members.finish'));
    }

    public function testFinish(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $chapter = Chapter::wherePath('1.1.1')->first();

        $points = $user->points;

        $this->actingAs($user);

        $response = $this->put(route('chapters.members.finish', $chapter));

        $response->assertRedirect(route('chapters.show', $chapter));
        $response->assertSessionDoesntHaveErrors();

        $this->assertDatabaseHas('chapter_members', [
            'chapter_id' => $chapter->id,
            'user_id' => $user->id,
            'state' => 'finished',
        ]);

        $response = $this->get(route('chapters.show', $chapter));
        $response->assertOk();
        $response->assertSeeText(__('chapter.members.finished'));
        $response->assertDontSeeText(__('chapter.members.finish'));

        $user->refresh();

        $chapterMember = ChapterMember::where([
            'chapter_id' => $chapter->id,
            'user_id' => $user->id,
        ])->firstOrFail();

        $this->assertTrue($chapterMember->isFinished());
        $this->assertDatabaseHas('activity_log', [
            'description' => ActivityService::ACTIVITY_CHAPTER_MEMBER_FINISHED,
            'subject_type' => $chapterMember::class,
            'subject_id' => $chapterMember->id,
            'causer_id' => $user->id,
            'causer_type' => $user::class,
        ]);
        $this->assertSame($points + 1, $user->fresh()->points);
    }
}
