<?php

namespace App\Http\Controllers;

use App\Http\Requests\FoodServingRequest;
use App\Http\Resources\FoodServingResource;
use App\Models\Food;
use App\Models\FoodServing;
use App\Services\FoodService;
use Illuminate\Support\Facades\Gate;

class FoodServingController extends Controller
{
    public function __construct(private FoodService $service)
    {
    }

    public function store(FoodServingRequest $request, Food $food)
    {
        $serving = $this->service->createServing($food, $request->validated());

        return (new FoodServingResource($serving->load('food')))->response()->setStatusCode(201);
    }

    public function update(FoodServingRequest $request, FoodServing $serving)
    {
        Gate::authorize('update', $serving);
        $this->service->updateServing($serving, $request->validated());

        return new FoodServingResource($serving->load('food'));
    }

    public function destroy(FoodServing $serving)
    {
        Gate::authorize('delete', $serving);
        $serving->delete();

        return response()->noContent();
    }
}
