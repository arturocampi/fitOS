<?php

namespace Database\Factories;

use App\Models\TrainingPlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TrainingPlan> */
class TrainingPlanFactory extends Factory
{
    protected $model = TrainingPlan::class;

    public function definition(): array
    {
        return ['user_id' => User::factory(), 'name' => fake()->unique()->words(2, true), 'description' => null, 'status' => 'draft'];
    }
}
