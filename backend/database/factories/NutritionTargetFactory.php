<?php

namespace Database\Factories;

use App\Models\NutritionTarget;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<NutritionTarget> */
class NutritionTargetFactory extends Factory
{
    protected $model = NutritionTarget::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'starts_on' => now()->startOfMonth()->toDateString(),
            'ends_on' => null,
            'energy_kcal' => 2000,
            'protein_g' => 120,
            'carbohydrates_g' => 220,
            'fat_g' => 70,
            'fiber_g' => 30,
        ];
    }
}
