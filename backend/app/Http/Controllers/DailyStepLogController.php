<?php

namespace App\Http\Controllers;

use App\Http\Requests\DailyStepLogRequest;
use App\Http\Requests\ListRequest;
use App\Http\Resources\DailyStepLogResource;
use App\Models\DailyStepLog;
use App\Services\ActivityService;
use Illuminate\Support\Facades\Gate;

class DailyStepLogController extends Controller
{
    public function __construct(private ActivityService $service)
    {
    }

    public function index(ListRequest $request)
    {
        return DailyStepLogResource::collection($this->service->query($request->user(), 'steps', $request->validated())->paginate($request->integer('per_page', 20))->withQueryString());
    }

    public function store(DailyStepLogRequest $request)
    {
        return (new DailyStepLogResource($this->service->create($request->user(), 'steps', $request->validated())))->response()->setStatusCode(201);
    }

    public function show(DailyStepLog $step)
    {
        Gate::authorize('view', $step);
        return new DailyStepLogResource($step);
    }

    public function update(DailyStepLogRequest $request, DailyStepLog $step)
    {
        return new DailyStepLogResource($this->service->update($step, 'steps', $request->validated()));
    }

    public function destroy(DailyStepLog $step)
    {
        Gate::authorize('delete', $step);
        $step->delete();
        return response()->noContent();
    }
}
