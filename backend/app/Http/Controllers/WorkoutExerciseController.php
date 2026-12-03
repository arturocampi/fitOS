<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorkoutExerciseRequest;
use App\Http\Resources\WorkoutSessionResource;
use App\Models\WorkoutExercise;
use App\Models\WorkoutSession;
use App\Services\WorkoutSessionService;
use Illuminate\Support\Facades\Gate;

class WorkoutExerciseController extends Controller
{
    public function __construct(private WorkoutSessionService $service)
    {
    }

    public function store(WorkoutExerciseRequest $request, WorkoutSession $session)
    {
        $exercise = $request->user()->exercises()->findOrFail($request->integer('exercise_id'));
        $workoutExercise = $this->service->addExercise($session, $exercise, $request->validated());

        return (new WorkoutSessionResource($this->service->load($session)))->response()
            ->setStatusCode($workoutExercise->wasRecentlyCreated ? 201 : 200);
    }

    public function update(WorkoutExerciseRequest $request, WorkoutExercise $workoutExercise)
    {
        $this->service->updateExercise($workoutExercise, $request->validated());

        return new WorkoutSessionResource($this->service->load($workoutExercise->session));
    }

    public function destroy(WorkoutExercise $workoutExercise)
    {
        Gate::authorize('delete', $workoutExercise);
        $session = $workoutExercise->session;
        if ($session->status !== 'in_progress') {
            abort(422, 'Reabre la sesión antes de modificar sus ejercicios.');
        }
        $this->service->deleteExercise($workoutExercise);

        return new WorkoutSessionResource($this->service->load($session));
    }
}
