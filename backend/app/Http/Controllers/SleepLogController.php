<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListRequest;
use App\Http\Requests\SleepLogRequest;
use App\Http\Resources\SleepLogResource;
use App\Models\SleepLog;
use App\Services\ActivityService;
use Illuminate\Support\Facades\Gate;

class SleepLogController extends Controller
{
    public function __construct(private ActivityService $service)
    {
    }

    public function index(ListRequest $request)
    {
        return SleepLogResource::collection($this->service->query($request->user(), 'sleep', $request->validated())->paginate($request->integer('per_page', 20))->withQueryString());
    }

    public function store(SleepLogRequest $request)
    {
        return (new SleepLogResource($this->service->create($request->user(), 'sleep', $request->validated())))->response()->setStatusCode(201);
    }

    public function show(SleepLog $sleep)
    {
        Gate::authorize('view', $sleep);
        return new SleepLogResource($sleep);
    }

    public function update(SleepLogRequest $request, SleepLog $sleep)
    {
        return new SleepLogResource($this->service->update($sleep, 'sleep', $request->validated()));
    }

    public function destroy(SleepLog $sleep)
    {
        Gate::authorize('delete', $sleep);
        $sleep->delete();
        return response()->noContent();
    }
}
