<?php

namespace App\Http\Resources;

use App\Domain\Metrics;
use App\Services\GoalService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GoalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'title' => $this->title, 'metric_key' => $this->metric_key, 'unit' => Metrics::UNITS[$this->metric_key],
            'start_value' => $this->start_value, 'target_value' => $this->target_value, 'start_date' => $this->start_date->format('Y-m-d'), 'target_date' => $this->target_date?->format('Y-m-d'),
            'status' => $this->status, 'progress' => app(GoalService::class)->progress($this->resource)];
    }
}
