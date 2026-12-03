<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfile extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'height_cm', 'birth_date', 'sex_at_birth', 'timezone', 'unit_system', 'date_format', 'theme', 'uses_site_theme', 'imported_meal_names'];

    protected function casts(): array
    {
        return ['height_cm' => 'float', 'birth_date' => 'date', 'uses_site_theme' => 'boolean', 'imported_meal_names' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
