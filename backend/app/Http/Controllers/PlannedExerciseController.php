<?php

namespace App\Http\Controllers;

use App\Http\Requests\PlannedExerciseRequest;
use App\Http\Requests\ReorderRequest;
use App\Http\Resources\TrainingPlanResource;
use App\Models\PlannedExercise;
use App\Models\TrainingDay;
use App\Services\TrainingPlanService;
use Illuminate\Support\Facades\Gate;

class PlannedExerciseController extends Controller
{
    public function __construct(private TrainingPlanService $service)
    {
    }

    public function store(PlannedExerciseRequest $request, TrainingDay $day)
    {
        $this->service->createPlannedExercise($day, $request->validated());

        return (new TrainingPlanResource($this->service->load($day->plan)))->response()->setStatusCode(201);
    }

    public function update(PlannedExerciseRequest $request, PlannedExercise $plannedExercise)
    {
        $plannedExercise->update($request->validated());

        return new TrainingPlanResource($this->service->load($plannedExercise->day->plan));
    }

    public function destroy(PlannedExercise $plannedExercise)
    {
        Gate::authorize('delete', $plannedExercise);
        $plan = $plannedExercise->day->plan;
        $this->service->deletePlannedExercise($plannedExercise);

        return new TrainingPlanResource($this->service->load($plan));
    }

    public function reorder(ReorderRequest $request, TrainingDay $day)
    {
        $this->service->reorderExercises($day, $request->validated('ids'));

        return new TrainingPlanResource($this->service->load($day->plan));
    }
}
