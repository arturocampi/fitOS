<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserProfileFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'height_cm' => 175, 'timezone' => 'Europe/Madrid', 'unit_system' => 'metric'];
    }
}
