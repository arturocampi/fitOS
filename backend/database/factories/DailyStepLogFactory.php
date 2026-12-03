<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class DailyStepLogFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'logged_on' => fake()->unique()->dateTimeBetween('-1 year', '-1 day')->format('Y-m-d'), 'steps' => 7000, 'source_type' => 'manual', 'notes' => null];
    }
}
