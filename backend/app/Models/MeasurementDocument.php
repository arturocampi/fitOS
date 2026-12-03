<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeasurementDocument extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'body_measurement_id', 'original_name', 'storage_path', 'mime_type', 'size_bytes', 'sha256', 'status'];

    protected $hidden = ['storage_path'];

    protected function casts(): array
    {
        return ['size_bytes' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
