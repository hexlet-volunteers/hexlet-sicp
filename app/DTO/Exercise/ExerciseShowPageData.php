<?php

namespace App\DTO\Exercise;

use App\Models\Exercise;
use App\Models\User;
use Spatie\LaravelData\Data;

class ExerciseShowPageData extends Data
{
    public function __construct(
        public Exercise $exercise,
        public bool $userCompletedExercise,
        public User $authUser,
        public Exercise $previousExercise,
        public Exercise $nextExercise,
        public bool $isShowSavedSolutionsButton,
    ) {
    }
}
