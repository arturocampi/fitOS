<?php

namespace App\Http\Controllers;

use App\Http\Requests\NutritionTargetListRequest;
use App\Http\Requests\NutritionTargetRequest;
use App\Http\Resources\NutritionTargetResource;
use App\Models\NutritionTarget;
use App\Services\NutritionTargetService;
use Illuminate\Support\Facades\Gate;

class NutritionTargetController extends Controller
{
    public function __construct(private NutritionTargetService $service)
    {
    }

    public function index(NutritionTargetListRequest $request)
    {
        return NutritionTargetResource::collection(
            $this->service->query($request->user())
                ->paginate($request->integer('per_page', 20))
                ->withQueryString()
        );
    }

    public function store(NutritionTargetRequest $request)
    {
        $target = $this->service->create($request->user(), $request->validated());

        return (new NutritionTargetResource($target))->response()->setStatusCode(201);
    }

    public function show(NutritionTarget $target)
    {
        Gate::authorize('view', $target);

        return new NutritionTargetResource($target);
    }

    public function update(NutritionTargetRequest $request, NutritionTarget $target)
    {
        return new NutritionTargetResource($this->service->update($target, $request->validated()));
    }

    public function destroy(NutritionTarget $target)
    {
        Gate::authorize('delete', $target);
        $target->delete();

        return response()->noContent();
    }
}
