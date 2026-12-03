<?php

namespace App\Http\Controllers;

use App\Http\Requests\MealTemplateItemRequest;
use App\Http\Requests\ReorderRequest;
use App\Http\Resources\MealTemplateResource;
use App\Models\MealTemplate;
use App\Models\MealTemplateItem;
use App\Services\MealTemplateService;
use Illuminate\Support\Facades\Gate;

class MealTemplateItemController extends Controller
{
    public function __construct(private MealTemplateService $service)
    {
    }

    public function store(MealTemplateItemRequest $request, MealTemplate $meal)
    {
        $this->service->createItem($meal, $request->validated());

        return (new MealTemplateResource($this->service->load($meal)))->response()->setStatusCode(201);
    }

    public function update(MealTemplateItemRequest $request, MealTemplateItem $item)
    {
        $this->service->updateItem($item, $request->validated());

        return new MealTemplateResource($this->service->load($item->meal));
    }

    public function destroy(MealTemplateItem $item)
    {
        Gate::authorize('delete', $item);
        $meal = $item->meal;
        $this->service->deleteItem($item);

        return new MealTemplateResource($this->service->load($meal));
    }

    public function reorder(ReorderRequest $request, MealTemplate $meal)
    {
        $this->service->reorderItems($meal, $request->validated('ids'));

        return new MealTemplateResource($this->service->load($meal));
    }
}
