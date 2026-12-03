<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MeasurementDocumentFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'original_name' => 'prueba.pdf', 'storage_path' => 'documents/test.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 20, 'sha256' => str_repeat('a', 64), 'status' => 'review_required'];
    }
}
