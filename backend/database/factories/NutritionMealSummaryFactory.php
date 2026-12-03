<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class NutritionMealSummaryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'consumed_on' => '2026-01-01',
            'meal_name' => 'Desayuno de prueba',
            'meal_type' => 'breakfast',
            'source_key' => hash('sha256', (string) Str::uuid()),
            'energy_kcal' => 250,
            'protein_g' => 15,
            'carbohydrates_g' => 30,
            'fat_g' => 8,
            'fiber_g' => null,
            'notes' => null,
        ];
    }
}
