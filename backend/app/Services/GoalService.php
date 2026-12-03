<?php

namespace App\Services;

use App\Models\Goal;

class GoalService
{
    public function progress(Goal $goal): array
    {
        $m = app(MeasurementService::class)->filter($goal->user->measurements()->getQuery(), ['from' => $goal->start_date->format('Y-m-d')], $goal->user->profile?->timezone ?? 'Europe/Madrid')
            ->whereNotNull($goal->metric_key)
            ->orderByDesc('measured_at')->orderByDesc('id')->first();
        $current = $m?->{$goal->metric_key};
        $span = $goal->target_value - $goal->start_value;
        $raw = $current === null ? null : ($span == 0 ? ($current == $goal->target_value ? 100.0 : 0.0) : round(($current - $goal->start_value) / $span * 100, 2));

        return ['current_value' => $current, 'measured_at' => $m?->measured_at->toISOString(), 'percent' => $raw, 'bar_percent' => $raw === null ? null : max(0, min(100, $raw))];
    }
}
