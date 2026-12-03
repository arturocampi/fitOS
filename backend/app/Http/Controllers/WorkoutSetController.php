<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorkoutSetRequest;
use App\Http\Resources\WorkoutSessionResource;
use App\Models\WorkoutExercise;
use App\Models\WorkoutSet;
use App\Services\WorkoutSessionService;
use Illuminate\Support\Facades\Gate;

class WorkoutSetController extends Controller
{
    public function __construct(private WorkoutSessionService $service)
    {
    }

    public function store(WorkoutSetRequest $request, WorkoutExercise $workoutExercise)
    {
        $set = $this->service->createSet($workoutExercise, $request->validated());

        return (new WorkoutSessionResource($this->service->load($workoutExercise->session)))->response()
            ->setStatusCode($set->wasRecentlyCreated ? 201 : 200);
    }

    public function update(WorkoutSetRequest $request, WorkoutSet $workoutSet)
    {
        $this->service->updateSet($workoutSet, $request->validated());

        return new WorkoutSessionResource($this->service->load($workoutSet->workoutExercise->session));
    }

    public function destroy(WorkoutSet $workoutSet)
    {
        Gate::authorize('delete', $workoutSet);
        $session = $workoutSet->workoutExercise->session;
        if ($session->status !== 'in_progress') {
            abort(422, 'Reabre la sesión antes de modificar sus series.');
        }
        $this->service->deleteSet($workoutSet);

        return new WorkoutSessionResource($this->service->load($session));
    }
}
