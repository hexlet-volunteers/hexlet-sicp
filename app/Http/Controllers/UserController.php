<?php

namespace App\Http\Controllers;

use App\Components\ActivityChart\ActivityChart;
use App\DTO\User\UserShowPageData;
use App\Models\User;
use App\Models\Chapter;
use App\Services\RatingCalculator;
use App\Services\ChapterProgressService;
use Illuminate\View\View;

class UserController extends Controller
{
    public function show(
        User $user,
        RatingCalculator $ratingCalculator,
        ChapterProgressService $chapterProgressService
    ): View {
        $rating = $ratingCalculator->calculate();
        $userInRating = $rating->get($user->id);

        $user->load('chapterMembers', 'exerciseMembers');

        $rootChapters = Chapter::with(['children', 'exercises'])
            ->whereNull('parent_id')
            ->get()
            ->sortBy('path');

        $chapterMembers = $user->chapterMembers->keyBy('chapter_id');
        $exerciseMembers = $user->exerciseMembers->keyBy('exercise_id');

        $page = new UserShowPageData(
            user: $user,
            position: $rating->has($user->id)
                ? $userInRating->position
                : 'N/A',
            points: $user->points,
            activityChart: ActivityChart::for($user->id),
            chaptersProgress: $rootChapters->map(
                fn($chapter) => $chapterProgressService->buildChapterProgress(
                    $chapter,
                    $chapterMembers,
                    $exerciseMembers
                )
            ),
        );

        return view('user.show', ['pageData' => $page]);
    }
}
