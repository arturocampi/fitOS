<?php

namespace App\Http\Controllers;

use App\Http\Requests\TrainingPlanRequest;
use App\Http\Resources\TrainingPlanResource;
use App\Models\TrainingPlan;
use App\Services\TrainingPlanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TrainingPlanController extends Controller
{
    public function __construct(private TrainingPlanService $service)
    {
    }

    public function index(Request $request)
    {
        $plans = $request->user()->trainingPlans()->with(['days.plannedExercises.exercise'])
            ->orderByRaw("CASE status WHEN 'active' THEN 1 WHEN 'draft' THEN 2 ELSE 3 END")
            ->orderBy('name')->get();

        return TrainingPlanResource::collection($plans);
    }

    public function store(TrainingPlanRequest $request)
    {
        $plan = $request->user()->trainingPlans()->create($request->validated());

        return (new TrainingPlanResource($this->service->load($plan)))->response()->setStatusCode(201);
    }

    public function show(TrainingPlan $plan)
    {
        Gate::authorize('view', $plan);

        return new TrainingPlanResource($this->service->load($plan));
    }

    public function update(TrainingPlanRequest $request, TrainingPlan $plan)
    {
        $plan->update($request->validated());

        return new TrainingPlanResource($this->service->load($plan));
    }

    public function destroy(TrainingPlan $plan)
    {
        Gate::authorize('delete', $plan);
        $plan->delete();

        return response()->noContent();
    }
}
