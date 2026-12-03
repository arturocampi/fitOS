<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkoutExercise extends Model
{
    use HasFactory;

    protected $fillable = [
        'workout_session_id',
        'exercise_id',
        'client_request_id',
        'position',
        'name',
        'primary_muscle_group',
        'equipment',
        'instructions',
        'planned_sets',
        'planned_reps_min',
        'planned_reps_max',
        'planned_load_kg',
        'planned_effort_type',
        'planned_effort',
        'planned_rest_seconds',
        'notes',
    ];

    protected function casts(): array
    {
        return ['planned_load_kg' => 'float', 'planned_effort' => 'float'];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(WorkoutSession::class, 'workout_session_id');
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    public function sets(): HasMany
    {
        return $this->hasMany(WorkoutSet::class)->orderBy('position')->orderBy('id');
    }
}
