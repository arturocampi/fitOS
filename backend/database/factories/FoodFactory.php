<?php

namespace Database\Factories;

use App\Models\Food;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Food> */
class FoodFactory extends Factory
{
    protected $model = Food::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->unique()->words(2, true),
            'brand' => fake()->optional()->company(),
            'energy_kcal' => fake()->randomFloat(2, 0, 800),
            'protein_g' => fake()->randomFloat(3, 0, 100),
            'carbohydrates_g' => fake()->randomFloat(3, 0, 100),
            'fat_g' => fake()->randomFloat(3, 0, 100),
            'fiber_g' => fake()->randomFloat(3, 0, 50),
        ];
    }
}
