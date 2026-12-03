<?php

namespace Database\Factories;

use App\Models\Food;
use App\Models\FoodServing;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FoodServing> */
class FoodServingFactory extends Factory
{
    protected $model = FoodServing::class;

    public function definition(): array
    {
        return [
            'food_id' => Food::factory(),
            'name' => fake()->unique()->word(),
            'grams' => fake()->randomFloat(3, 1, 1000),
        ];
    }
}
