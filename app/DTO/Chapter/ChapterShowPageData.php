<?php

namespace App\DTO\Chapter;

use App\Models\Chapter;
use App\Models\ChapterMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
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

    public static function fromPageData(
        Model $currentChapterMember,
        Chapter $chapter,
        User $authUser,
        Chapter $previousChapter,
        Chapter $nextChapter,
    ): self {
        if (!$currentChapterMember instanceof ChapterMember) {
            throw new InvalidArgumentException('Expected a ChapterMember model.');
        }

        return new self(
            currentChapterMember: $currentChapterMember,
            chapter: $chapter,
            authUser: $authUser,
            previousChapter: $previousChapter,
            nextChapter: $nextChapter,
        );
    }
}
