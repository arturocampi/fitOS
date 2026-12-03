<?php

namespace App\Models;

use App\Domain\Metrics;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BodyMeasurement extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'measured_at', 'measured_on', 'mfp_import_key', 'notes', 'source_type', 'weight_kg', 'body_fat_percent', 'fat_mass_kg', 'skeletal_muscle_kg', 'lean_mass_kg', 'body_water_kg', 'basal_metabolic_rate_kcal', 'visceral_fat_level', 'waist_cm', 'chest_cm', 'arm_cm', 'thigh_cm'];

    protected function casts(): array
    {
        return ['measured_at' => 'immutable_datetime', 'measured_on' => 'immutable_date', ...array_fill_keys(array_keys(Metrics::UNITS), 'float')];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(MeasurementDocument::class);
    }

    public function setMeasuredOnAttribute(mixed $value): void
    {
        $this->attributes['measured_on'] = $value === null ? null : ($value instanceof \DateTimeInterface ? $value->format('Y-m-d') : substr($value, 0, 10));
    }
}
