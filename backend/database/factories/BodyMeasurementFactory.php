<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class BodyMeasurementFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'measured_at' => now()->subDay(), 'weight_kg' => 80, 'body_fat_percent' => 20, 'source_type' => 'manual'];
    }
}
