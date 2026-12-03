<?php

namespace App\Http\Controllers;

use App\Http\Requests\FoodIntakeItemRequest;
use App\Http\Resources\FoodIntakeResource;
use App\Models\FoodIntake;
use App\Models\FoodIntakeItem;
use App\Services\NutritionDiaryService;
use Illuminate\Support\Facades\Gate;

class FoodIntakeItemController extends Controller
{
    public function __construct(private NutritionDiaryService $service)
    {
    }

    public function store(FoodIntakeItemRequest $request, FoodIntake $intake)
    {
        $this->service->addItem($intake, $request->validated());

        return (new FoodIntakeResource($this->service->load($intake)))->response()->setStatusCode(201);
    }

    public function update(FoodIntakeItemRequest $request, FoodIntakeItem $item)
    {
        $this->service->updateItem($item, (float) $request->validated('grams'));

        return new FoodIntakeResource($this->service->load($item->intake));
    }

    public function destroy(FoodIntakeItem $item)
    {
        Gate::authorize('delete', $item);
        $intake = $item->intake;
        $this->service->deleteItem($item);

        return new FoodIntakeResource($this->service->load($intake));
    }
}
