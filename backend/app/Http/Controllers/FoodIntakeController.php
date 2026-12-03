<?php

namespace App\Http\Controllers;

use App\Http\Requests\FoodIntakeListRequest;
use App\Http\Requests\FoodIntakeRequest;
use App\Http\Resources\FoodIntakeResource;
use App\Models\FoodIntake;
use App\Services\NutritionDiaryService;
use Illuminate\Support\Facades\Gate;

class FoodIntakeController extends Controller
{
    public function __construct(private NutritionDiaryService $service)
    {
    }

    public function index(FoodIntakeListRequest $request)
    {
        return FoodIntakeResource::collection(
            $this->service->filteredQuery($request->user(), $request->validated())
                ->paginate($request->integer('per_page', 20))
                ->withQueryString()
        );
    }

    public function store(FoodIntakeRequest $request)
    {
        $intake = $this->service->create($request->user(), $request->validated());

        return (new FoodIntakeResource($intake))->response()->setStatusCode($intake->wasRecentlyCreated ? 201 : 200);
    }

    public function show(FoodIntake $intake)
    {
        Gate::authorize('view', $intake);

        return new FoodIntakeResource($this->service->load($intake));
    }

    public function update(FoodIntakeRequest $request, FoodIntake $intake)
    {
        return new FoodIntakeResource($this->service->update($intake, $request->validated()));
    }

    public function destroy(FoodIntake $intake)
    {
        Gate::authorize('delete', $intake);
        $intake->delete();

        return response()->noContent();
    }
}
