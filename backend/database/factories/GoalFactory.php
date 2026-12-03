<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class GoalFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'title' => 'Objetivo de prueba', 'metric_key' => 'weight_kg', 'start_value' => 80, 'target_value' => 75, 'start_date' => now()->subMonth()->toDateString(), 'status' => 'active'];
    }
}
