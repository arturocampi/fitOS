<?php

namespace Database\Factories;

use App\Models\FoodIntake;
use App\Models\FoodIntakeItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FoodIntakeItem> */
class FoodIntakeItemFactory extends Factory
{
    protected $model = FoodIntakeItem::class;

    public function definition(): array
    {
        return [
            'food_intake_id' => FoodIntake::factory(),
            'food_id' => null,
            'position' => 1,
            'name_snapshot' => 'Alimento de prueba',
            'brand_snapshot' => null,
            'grams' => 100,
            'energy_kcal_per_100g' => 200,
            'protein_g_per_100g' => 10,
            'carbohydrates_g_per_100g' => 20,
            'fat_g_per_100g' => 5,
            'fiber_g_per_100g' => 2,
        ];
    }
}
