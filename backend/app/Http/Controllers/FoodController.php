<?php

namespace App\Http\Controllers;

use App\Http\Requests\FoodListRequest;
use App\Http\Requests\FoodRequest;
use App\Http\Resources\FoodResource;
use App\Models\Food;
use App\Services\FoodService;
use Illuminate\Support\Facades\Gate;

class FoodController extends Controller
{
    public function __construct(private FoodService $service)
    {
    }

    public function index(FoodListRequest $request)
    {
        return FoodResource::collection(
            $this->service->filteredQuery($request->user(), $request->validated())
                ->paginate($request->integer('per_page', 20))
                ->withQueryString()
        );
    }

    public function store(FoodRequest $request)
    {
        $food = $this->service->createFood($request->user(), $request->validated());

        return (new FoodResource($food->load('servings')))->response()->setStatusCode(201);
    }

    public function show(Food $food)
    {
        Gate::authorize('view', $food);

        return new FoodResource($food->load('servings'));
    }

    public function update(FoodRequest $request, Food $food)
    {
        Gate::authorize('update', $food);
        $this->service->updateFood($food, $request->validated());

        return new FoodResource($food->load('servings'));
    }

    public function destroy(Food $food)
    {
        Gate::authorize('delete', $food);
        $this->service->deleteFood($food);

        return response()->noContent();
    }
}
