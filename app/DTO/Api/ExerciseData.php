<?php

namespace App\DTO\Api;

use App\Models\Exercise;
use Spatie\LaravelData\Data;

class ExerciseData extends Data
{
    public function __construct(
        public int $id,
        public bool $has_tests,
        public string $test_code,
        public bool $has_teacher_solution,
        public string $teacher_solution_code,
        public string $prepared_code = '',
        public string $original_code = '',
    ) {
    }

    public static function fromModel(Exercise $exercise): self
    {
        $hasTests = $exercise->hasTests();
        $hasTeacherSolution = $exercise->hasTeacherSolution();

        return new self(
            id: $exercise->id,
            has_tests: $hasTests,
            test_code: $hasTests
                ? $exercise->getExerciseTests()
                : '',
            has_teacher_solution: $hasTeacherSolution,
            teacher_solution_code: $hasTeacherSolution
                ? $exercise->getExerciseTeacherSolution()
                : '',
        );
    }
}
