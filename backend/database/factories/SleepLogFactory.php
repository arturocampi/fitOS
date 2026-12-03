<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class SleepLogFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'client_request_id' => (string) Str::uuid(), 'started_at' => now()->subDay()->startOfDay(), 'ended_at' => now()->subDay()->startOfDay()->addHours(8), 'quality' => null, 'source_type' => 'manual', 'notes' => null];
    }
}
