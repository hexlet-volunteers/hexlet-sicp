<?php

namespace App\DTO\User;

use App\Components\ActivityChart\ActivityChart;
use App\DTO\Progress\ChapterProgressData;
use App\Models\User;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;

class UserShowPageData extends Data
{
    /**
     * @param Collection<int, ChapterProgressData> $chaptersProgress
     */
    public function __construct(
        public User $user,
        public int|string $position,
        public int $points,
        public ActivityChart $activityChart,
        public Collection $chaptersProgress,
    ) {
    }
}
