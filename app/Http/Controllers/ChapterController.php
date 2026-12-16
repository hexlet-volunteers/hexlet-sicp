<?php

namespace App\Http\Controllers;

use App\DTO\Chapter\ChapterShowPageData;
use App\Models\Chapter;
use App\Models\ChapterMember;
use App\Models\User;
use Illuminate\View\View;

class ChapterController extends Controller
{
    public function index(): View
    {
        $chapters = Chapter::with('exercises')->get()->groupBy('parent_id');

        return view('chapter.index', compact('chapters'));
    }

    public function show(Chapter $chapter): View
    {
        $chapter->load([
            'parent',
            'children',
            'exercises',
            'comments',
        ]);

        $authUser = auth()->user() ?? new User();

        /** @var ChapterMember $currentChapterMember */
        $currentChapterMember = $chapter
                ->members()
                ->whereUserId($authUser->id)->firstOr(function () use ($chapter, $authUser): ChapterMember {
                    $chapterMember = new ChapterMember([]);

                    $chapterMember->user()->associate($authUser);
                    $chapterMember->chapter()->associate($chapter);

                    return $chapterMember;
                });

        $page = new ChapterShowPageData(
            currentChapterMember: $currentChapterMember,
            chapter: $chapter,
            authUser: $authUser,
            previousChapter: Chapter::whereId($chapter->id - 1)->firstOrNew([]),
            nextChapter: Chapter::whereId($chapter->id + 1)->firstOrNew([]),
        );

        return view('chapter.show', ['pageData' => $page]);
    }
}
