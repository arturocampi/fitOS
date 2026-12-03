<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlannedExercise extends Model
{
    use HasFactory;

    protected $fillable = [
        'training_day_id',
        'exercise_id',
        'position',
        'target_sets',
        'target_reps_min',
        'target_reps_max',
        'target_load_kg',
        'effort_type',
        'target_effort',
        'rest_seconds',
        'notes',
    ];

    protected function casts(): array
    {
        return ['target_load_kg' => 'float', 'target_effort' => 'float'];
    }

    public function day(): BelongsTo
    {
        return $this->belongsTo(TrainingDay::class, 'training_day_id');
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }
}
