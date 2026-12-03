<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CardioSessionFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'client_request_id' => (string) Str::uuid(), 'activity_type' => 'walking', 'started_at' => now()->subDay(), 'duration_seconds' => 1800, 'distance_km' => null, 'average_heart_rate' => null, 'maximum_heart_rate' => null, 'source_type' => 'manual', 'notes' => null];
    }
}
