<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NutritionTarget extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'starts_on',
        'ends_on',
        'energy_kcal',
        'protein_g',
        'carbohydrates_g',
        'fat_g',
        'fiber_g',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'energy_kcal' => 'decimal:2',
            'protein_g' => 'decimal:3',
            'carbohydrates_g' => 'decimal:3',
            'fat_g' => 'decimal:3',
            'fiber_g' => 'decimal:3',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
