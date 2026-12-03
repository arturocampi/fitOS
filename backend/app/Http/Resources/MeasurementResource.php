<?php

namespace App\Http\Resources;

use App\Domain\Metrics;
use App\Services\MeasurementService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MeasurementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'measured_at' => $this->measured_at->toISOString(),
            'measurement_date' => $this->measured_on?->format('Y-m-d') ?? $this->measured_at->setTimezone($request->user()->profile?->timezone ?? 'Europe/Madrid')->format('Y-m-d'),
            'time_precision' => $this->measured_on === null ? 'datetime' : 'date',
            'linked_documents' => $this->whenLoaded('documents', fn () => $this->documents->map(fn ($document) => ['id' => $document->id, 'status' => $document->status])->values()),
            ...$this->resource->only(array_keys(Metrics::UNITS)), 'source_type' => $this->source_type, 'notes' => $this->notes,
            'metrics' => app(MeasurementService::class)->metrics($this->resource, $request->user()->profile?->height_cm), 'created_at' => $this->created_at->toISOString()];
    }
}
