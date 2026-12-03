<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReorderRequest;
use App\Http\Requests\TrainingDayRequest;
use App\Http\Resources\TrainingPlanResource;
use App\Models\TrainingDay;
use App\Models\TrainingPlan;
use App\Services\TrainingPlanService;
use Illuminate\Support\Facades\Gate;

class TrainingDayController extends Controller
{
    public function __construct(private TrainingPlanService $service)
    {
    }

    public function store(TrainingDayRequest $request, TrainingPlan $plan)
    {
        $this->service->createDay($plan, $request->validated());

        return (new TrainingPlanResource($this->service->load($plan)))->response()->setStatusCode(201);
    }

    public function update(TrainingDayRequest $request, TrainingDay $day)
    {
        $day->update($request->validated());

        return new TrainingPlanResource($this->service->load($day->plan));
    }

    public function destroy(TrainingDay $day)
    {
        Gate::authorize('delete', $day);
        $plan = $day->plan;
        $this->service->deleteDay($day);

        return new TrainingPlanResource($this->service->load($plan));
    }

    public function reorder(ReorderRequest $request, TrainingPlan $plan)
    {
        $this->service->reorderDays($plan, $request->validated('ids'));

        return new TrainingPlanResource($this->service->load($plan));
    }
}
