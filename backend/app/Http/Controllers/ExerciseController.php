<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExerciseListRequest;
use App\Http\Requests\ExerciseRequest;
use App\Http\Resources\ExerciseResource;
use App\Models\Exercise;
use App\Services\ExerciseService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ExerciseController extends Controller
{
    public function __construct(private ExerciseService $service)
    {
    }

    public function index(ExerciseListRequest $request)
    {
        return ExerciseResource::collection(
            $this->service->filteredQuery($request->user(), $request->validated())
                ->paginate($request->integer('per_page', 20))
                ->withQueryString()
        );
    }

    public function store(ExerciseRequest $request)
    {
        return new ExerciseResource($request->user()->exercises()->create($request->validated()));
    }

    public function show(Exercise $exercise)
    {
        Gate::authorize('view', $exercise);

        return new ExerciseResource($exercise);
    }

    public function update(ExerciseRequest $request, Exercise $exercise)
    {
        Gate::authorize('update', $exercise);
        $exercise->update($request->validated());

        return new ExerciseResource($exercise);
    }

    public function destroy(Exercise $exercise)
    {
        Gate::authorize('delete', $exercise);
        if ($exercise->plannedExercises()->exists()) {
            throw ValidationException::withMessages([
                'exercise' => 'Este ejercicio forma parte de una rutina. Archívalo o quítalo primero de la rutina.',
            ]);
        }
        $exercise->delete();

        return response()->noContent();
    }
}
