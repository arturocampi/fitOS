<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyStepLog extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'logged_on', 'steps', 'source_type', 'notes'];

    protected function casts(): array
    {
        return ['logged_on' => 'immutable_date', 'steps' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function setLoggedOnAttribute(mixed $value): void
    {
        $this->attributes['logged_on'] = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value;
    }
}
