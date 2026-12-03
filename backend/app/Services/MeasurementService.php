<?php

namespace App\Services;

use App\Domain\Metrics;
use App\Models\BodyMeasurement;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class MeasurementService
{
    public function metrics(BodyMeasurement $m, ?float $height): array
    {
        $result = [];
        foreach (Metrics::UNITS as $key => $unit) {
            $result[$key] = ['value' => $m->$key, 'unit' => $unit, 'kind' => 'observed'];
        }
        if ($m->fat_mass_kg === null && $m->weight_kg !== null && $m->body_fat_percent !== null) {
            $result['fat_mass_kg'] = ['value' => round($m->weight_kg * $m->body_fat_percent / 100, 2), 'unit' => 'kg', 'kind' => 'estimated'];
        }
        if ($m->lean_mass_kg === null && $m->weight_kg !== null && $result['fat_mass_kg']['value'] !== null) {
            $result['lean_mass_kg'] = ['value' => round($m->weight_kg - $result['fat_mass_kg']['value'], 2), 'unit' => 'kg', 'kind' => 'estimated'];
        }
        $result['bmi'] = ['value' => $height && $m->weight_kg !== null ? round($m->weight_kg / ($height / 100) ** 2, 2) : null, 'unit' => 'kg/m²', 'kind' => 'derived'];

        return $result;
    }

    public function differences(array $a, array $b): array
    {
        $result = [];
        foreach ($b as $key => $metric) {
            $first = $a[$key]['value'] ?? null;
            $second = $metric['value'];
            $delta = $first !== null && $second !== null ? round($second - $first, 2) : null;
            $result[$key] = ['absolute' => $delta, 'relative_percent' => $delta !== null && $first != 0 ? round($delta / $first * 100, 2) : null, 'unit' => $metric['unit'] === '%' ? 'pp' : $metric['unit']];
        }

        return $result;
    }

    public function filter(Builder $query, array $filters, string $timezone): Builder
    {
        if (! empty($filters['from'])) {
            $query->where(fn ($q) => $q->where('measured_on', '>=', $filters['from'])
                ->orWhere(fn ($timed) => $timed->whereNull('measured_on')->where('measured_at', '>=', CarbonImmutable::parse($filters['from'], $timezone)->startOfDay()->utc())));
        }
        if (! empty($filters['to'])) {
            $query->where(fn ($q) => $q->where('measured_on', '<=', $filters['to'])
                ->orWhere(fn ($timed) => $timed->whereNull('measured_on')->where('measured_at', '<=', CarbonImmutable::parse($filters['to'], $timezone)->endOfDay()->utc())));
        }

        return $query;
    }

    public function normalize(array $data, string $timezone = 'Europe/Madrid'): array
    {
        if (isset($data['measured_on'])) {
            $data['measured_at'] = CarbonImmutable::parse($data['measured_on'].' 00:00:00', $timezone)->utc();
        } elseif (isset($data['measured_at'])) {
            $data['measured_at'] = CarbonImmutable::parse($data['measured_at'])->utc();
            $data['measured_on'] = null;
        }

        return $data;
    }
}
