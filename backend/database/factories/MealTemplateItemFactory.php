<?php

namespace Database\Factories;

use App\Models\Food;
use App\Models\MealTemplate;
use App\Models\MealTemplateItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MealTemplateItem> */
class MealTemplateItemFactory extends Factory
{
    protected $model = MealTemplateItem::class;

    public function definition(): array
    {
        return [
            'meal_template_id' => MealTemplate::factory(),
            'food_id' => Food::factory(),
            'food_serving_id' => null,
            'grams' => fake()->randomFloat(3, 1, 1000),
            'position' => 1,
        ];
    }
}
