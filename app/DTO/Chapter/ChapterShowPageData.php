<?php

namespace App\DTO\Chapter;

use App\Models\Chapter;
use App\Models\ChapterMember;
use App\Models\User;
use Spatie\LaravelData\Data;

class ChapterShowPageData extends Data
{
    public function __construct(
        public ChapterMember $currentChapterMember,
        public Chapter $chapter,
        public User $authUser,
        public Chapter $previousChapter,
        public Chapter $nextChapter,
    ) {
    }
}
