<?php

namespace Database\Factories;

use App\Models\Exercise;
use App\Models\PlannedExercise;
use App\Models\TrainingDay;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PlannedExercise> */
class PlannedExerciseFactory extends Factory
{
    protected $model = PlannedExercise::class;

    public function definition(): array
    {
        return [
            'training_day_id' => TrainingDay::factory(),
            'exercise_id' => Exercise::factory(),
            'position' => 1,
            'target_sets' => 3,
            'target_reps_min' => 8,
            'target_reps_max' => 12,
            'target_load_kg' => null,
            'effort_type' => null,
            'target_effort' => null,
            'rest_seconds' => 90,
            'notes' => null,
        ];
    }
}
