<?php

namespace App\Http\Controllers;

use App\DTO\Exercise\ExerciseShowPageData;
use App\Models\Exercise;
use App\Models\User;
use Illuminate\View\View;

class ExerciseController extends Controller
{
    public function index(): View
    {
        $exercisesGroups = Exercise::orderBy('id')->get()
            ->groupBy(function (Exercise $exercise) {
                return substr($exercise->path, 0, 1);
            });
        return view('exercise.index', compact('exercisesGroups'));
    }

    public function show(Exercise $exercise): View
    {
        $exercise->load('chapter', 'users', 'comments');

        $authUser = auth()->user() ?? new User();
        $userSolutions = $authUser->solutions()
            ->where('exercise_id', $exercise->id)
            ->get();

        $page = new ExerciseShowPageData(
            exercise: $exercise,
            userCompletedExercise: $authUser->exerciseMembers()
                ->where('exercise_id', $exercise->id)
                ->exists(),
            authUser: $authUser,
            previousExercise: Exercise::whereId($exercise->id - 1)->firstOrNew([]),
            nextExercise: Exercise::whereId($exercise->id + 1)->firstOrNew([]),
            isShowSavedSolutionsButton: collect($userSolutions)->isEmpty(),
        );

        return view('exercise.show', ['pageData' => $page]);
    }
}
