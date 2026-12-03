<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CardioSession extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'client_request_id', 'activity_type', 'started_at', 'duration_seconds', 'distance_km', 'average_heart_rate', 'maximum_heart_rate', 'source_type', 'notes'];

    protected function casts(): array
    {
        return ['started_at' => 'immutable_datetime', 'duration_seconds' => 'integer', 'distance_km' => 'float', 'average_heart_rate' => 'integer', 'maximum_heart_rate' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
