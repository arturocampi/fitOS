<?php

namespace Database\Factories;

use App\Models\MealTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MealTemplate> */
class MealTemplateFactory extends Factory
{
    protected $model = MealTemplate::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->unique()->words(2, true),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
