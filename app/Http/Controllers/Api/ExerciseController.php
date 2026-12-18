<?php

namespace App\Http\Controllers\Api;

use App\DTO\Api\ExerciseData;
use App\Models\Exercise;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class ExerciseController extends Controller
{
    /**
     * Get exercise
     */
    public function show(Exercise $exercise): JsonResponse
    {
        return response()->json([
            'exercise' => ExerciseData::fromModel($exercise)->toArray(),
        ]);
    }
}
