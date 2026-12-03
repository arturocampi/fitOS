<?php

namespace Database\Factories;

use App\Models\WorkoutExercise;
use App\Models\WorkoutSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorkoutExercise> */
class WorkoutExerciseFactory extends Factory
{
    protected $model = WorkoutExercise::class;

    public function definition(): array
    {
        return [
            'workout_session_id' => WorkoutSession::factory(),
            'position' => 1,
            'name' => 'Ejercicio de prueba',
            'primary_muscle_group' => 'chest',
            'equipment' => 'bodyweight',
        ];
    }
}
