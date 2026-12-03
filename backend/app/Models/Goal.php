<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Goal extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'title', 'metric_key', 'start_value', 'target_value', 'start_date', 'target_date', 'status'];

    protected function casts(): array
    {
        return ['start_value' => 'float', 'target_value' => 'float', 'start_date' => 'immutable_date', 'target_date' => 'immutable_date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
