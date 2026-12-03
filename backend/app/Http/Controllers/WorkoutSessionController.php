<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorkoutSessionActionRequest;
use App\Http\Requests\WorkoutSessionListRequest;
use App\Http\Requests\WorkoutSessionRequest;
use App\Http\Resources\WorkoutSessionResource;
use App\Models\WorkoutSession;
use App\Services\WorkoutSessionService;
use Illuminate\Support\Facades\Gate;

class WorkoutSessionController extends Controller
{
    public function __construct(private WorkoutSessionService $service)
    {
    }

    public function index(WorkoutSessionListRequest $request)
    {
        return WorkoutSessionResource::collection(
            $this->service->filteredQuery($request->user(), $request->validated())
                ->paginate($request->integer('per_page', 10))
                ->withQueryString()
        );
    }

    public function store(WorkoutSessionRequest $request)
    {
        $session = $this->service->createSession($request->user(), $request->validated());

        return (new WorkoutSessionResource($session))->response()->setStatusCode($session->wasRecentlyCreated ? 201 : 200);
    }

    public function show(WorkoutSession $session)
    {
        Gate::authorize('view', $session);

        return new WorkoutSessionResource($this->service->load($session));
    }

    public function update(WorkoutSessionRequest $request, WorkoutSession $session)
    {
        $this->service->updateSession($session, $request->validated());

        return new WorkoutSessionResource($this->service->load($session));
    }

    public function destroy(WorkoutSession $session)
    {
        Gate::authorize('delete', $session);
        $session->delete();

        return response()->noContent();
    }

    public function complete(WorkoutSessionActionRequest $request, WorkoutSession $session)
    {
        $this->service->complete($session);

        return new WorkoutSessionResource($this->service->load($session));
    }

    public function cancel(WorkoutSessionActionRequest $request, WorkoutSession $session)
    {
        $this->service->cancel($session);

        return new WorkoutSessionResource($this->service->load($session));
    }

    public function reopen(WorkoutSessionActionRequest $request, WorkoutSession $session)
    {
        $this->service->reopen($session, $request->boolean('reopen_confirmed'));

        return new WorkoutSessionResource($this->service->load($session));
    }
}
