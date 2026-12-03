<?php

namespace App\Http\Controllers;

use App\Http\Requests\CardioSessionRequest;
use App\Http\Requests\ListRequest;
use App\Http\Resources\CardioSessionResource;
use App\Models\CardioSession;
use App\Services\ActivityService;
use Illuminate\Support\Facades\Gate;

class CardioSessionController extends Controller
{
    public function __construct(private ActivityService $service)
    {
    }

    public function index(ListRequest $request)
    {
        return CardioSessionResource::collection($this->service->query($request->user(), 'cardio', $request->validated())->paginate($request->integer('per_page', 20))->withQueryString());
    }

    public function store(CardioSessionRequest $request)
    {
        return (new CardioSessionResource($this->service->create($request->user(), 'cardio', $request->validated())))->response()->setStatusCode(201);
    }

    public function show(CardioSession $cardio)
    {
        Gate::authorize('view', $cardio);
        return new CardioSessionResource($cardio);
    }

    public function update(CardioSessionRequest $request, CardioSession $cardio)
    {
        return new CardioSessionResource($this->service->update($cardio, 'cardio', $request->validated()));
    }

    public function destroy(CardioSession $cardio)
    {
        Gate::authorize('delete', $cardio);
        $cardio->delete();
        return response()->noContent();
    }
}
