<?php

namespace App\Http\Controllers;

use App\Http\Requests\MealTemplateListRequest;
use App\Http\Requests\MealTemplateRequest;
use App\Http\Resources\MealTemplateResource;
use App\Models\MealTemplate;
use App\Services\MealTemplateService;
use Illuminate\Support\Facades\Gate;

class MealTemplateController extends Controller
{
    public function __construct(private MealTemplateService $service)
    {
    }

    public function index(MealTemplateListRequest $request)
    {
        return MealTemplateResource::collection(
            $this->service->filteredQuery($request->user(), $request->validated())
                ->paginate($request->integer('per_page', 20))
                ->withQueryString()
        );
    }

    public function store(MealTemplateRequest $request)
    {
        $meal = $this->service->createMeal($request->user(), $request->validated());

        return (new MealTemplateResource($this->service->load($meal)))->response()->setStatusCode(201);
    }

    public function show(MealTemplate $meal)
    {
        Gate::authorize('view', $meal);

        return new MealTemplateResource($this->service->load($meal));
    }

    public function update(MealTemplateRequest $request, MealTemplate $meal)
    {
        $this->service->updateMeal($meal, $request->validated());

        return new MealTemplateResource($this->service->load($meal));
    }

    public function destroy(MealTemplate $meal)
    {
        Gate::authorize('delete', $meal);
        $meal->delete();

        return response()->noContent();
    }
}
