<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListRequest;
use App\Http\Resources\GoalResource;
use App\Http\Resources\MeasurementResource;
use App\Services\MeasurementService;

class DashboardController extends Controller
{
    public function __invoke(ListRequest $r, MeasurementService $service)
    {
        $user = $r->user();
        $height = $user->profile?->height_cm;
        $query = $service->filter($user->measurements()->getQuery(), $r->validated(), $user->profile?->timezone ?? 'Europe/Madrid');
        $rows = $query->orderBy('measured_at')->orderBy('id')->get();
        $latest = $rows->last();
        $previous = $rows->count() > 1 ? $rows[$rows->count() - 2] : null;

        return ['data' => ['latest' => $latest ? new MeasurementResource($latest) : null,
            'differences' => $latest && $previous ? $service->differences($service->metrics($previous, $height), $service->metrics($latest, $height)) : null,
            'series' => $rows->map(fn ($m) => ['id' => $m->id, 'measured_at' => $m->measured_at->toISOString(), 'measurement_date' => $m->measured_on?->format('Y-m-d'), 'time_precision' => $m->measured_on === null ? 'datetime' : 'date', 'source_type' => $m->source_type, 'metrics' => $service->metrics($m, $height)]),
            'active_goals' => GoalResource::collection($user->goals()->where('status', 'active')->with('user.profile')->orderByDesc('id')->get()), 'count' => $rows->count()]];
    }
}
