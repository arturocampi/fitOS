<?php

namespace Database\Factories;

use App\Models\TrainingDay;
use App\Models\TrainingPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TrainingDay> */
class TrainingDayFactory extends Factory
{
    protected $model = TrainingDay::class;

    public function definition(): array
    {
        return ['training_plan_id' => TrainingPlan::factory(), 'name' => fake()->words(2, true), 'position' => 1, 'notes' => null];
    }
}
