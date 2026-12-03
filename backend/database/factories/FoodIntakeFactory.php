<?php

namespace Database\Factories;

use App\Models\FoodIntake;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<FoodIntake> */
class FoodIntakeFactory extends Factory
{
    protected $model = FoodIntake::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'meal_template_id' => null,
            'client_request_id' => (string) Str::uuid(),
            'consumed_at' => now()->subHour(),
            'meal_type' => 'other',
            'name' => null,
            'notes' => null,
        ];
    }
}
