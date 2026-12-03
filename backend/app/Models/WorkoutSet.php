<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkoutSet extends Model
{
    use HasFactory;

    protected $fillable = [
        'workout_exercise_id',
        'client_request_id',
        'position',
        'set_type',
        'load_kg',
        'repetitions',
        'effort_type',
        'effort_value',
        'rest_seconds',
        'is_completed',
        'notes',
    ];

    protected function casts(): array
    {
        return ['load_kg' => 'float', 'effort_value' => 'float', 'is_completed' => 'boolean'];
    }

    public function workoutExercise(): BelongsTo
    {
        return $this->belongsTo(WorkoutExercise::class);
    }
}
