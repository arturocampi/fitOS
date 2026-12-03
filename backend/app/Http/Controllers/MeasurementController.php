<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompareRequest;
use App\Http\Requests\ListRequest;
use App\Http\Requests\MeasurementRequest;
use App\Http\Resources\MeasurementResource;
use App\Models\BodyMeasurement;
use App\Models\MeasurementDocument;
use App\Services\MeasurementService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class MeasurementController extends Controller
{
    public function __construct(private MeasurementService $service)
    {
    }

    public function index(ListRequest $r)
    {
        return MeasurementResource::collection($this->service->filter($r->user()->measurements()->with('documents')->getQuery(), $r->validated(), $r->user()->profile?->timezone ?? 'Europe/Madrid')->orderByDesc('measured_at')->orderByDesc('id')->paginate($r->integer('per_page', 20))->withQueryString());
    }

    public function store(MeasurementRequest $r)
    {
        return new MeasurementResource($r->user()->measurements()->create($this->service->normalize($r->validated(), $r->user()->profile?->timezone ?? 'Europe/Madrid'))->load('documents'));
    }

    public function show(BodyMeasurement $measurement)
    {
        Gate::authorize('view', $measurement);

        return new MeasurementResource($measurement->load('documents'));
    }

    public function update(MeasurementRequest $r, BodyMeasurement $measurement)
    {
        Gate::authorize('update', $measurement);
        $measurement->update($this->service->normalize($r->validated(), $r->user()->profile?->timezone ?? 'Europe/Madrid'));

        return new MeasurementResource($measurement->load('documents'));
    }

    public function destroy(BodyMeasurement $measurement)
    {
        Gate::authorize('delete', $measurement);
        DB::transaction(function () use ($measurement) {
            MeasurementDocument::where('body_measurement_id', $measurement->id)->update(['status' => 'review_required']);
            $measurement->delete();
        });

        return response()->noContent();
    }

    public function compare(CompareRequest $r)
    {
        $a = $r->user()->measurements()->findOrFail($r->integer('first_id'));
        $b = $r->user()->measurements()->findOrFail($r->integer('second_id'));
        $height = $r->user()->profile?->height_cm;

        return ['data' => ['first' => new MeasurementResource($a), 'second' => new MeasurementResource($b), 'differences' => $this->service->differences($this->service->metrics($a, $height), $this->service->metrics($b, $height))]];
    }
}
