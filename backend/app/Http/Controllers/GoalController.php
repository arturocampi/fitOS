<?php

namespace App\Http\Controllers;

use App\Http\Requests\GoalRequest;
use App\Http\Requests\ListRequest;
use App\Http\Resources\GoalResource;
use App\Models\Goal;
use Illuminate\Support\Facades\Gate;

class GoalController extends Controller
{
    public function index(ListRequest $r)
    {
        return GoalResource::collection($r->user()->goals()->with('user.profile')->orderByDesc('id')->paginate($r->integer('per_page', 20)));
    }

    public function store(GoalRequest $r)
    {
        return new GoalResource($r->user()->goals()->create($r->validated()));
    }

    public function show(Goal $goal)
    {
        Gate::authorize('view', $goal);

        return new GoalResource($goal);
    }

    public function update(GoalRequest $r, Goal $goal)
    {
        Gate::authorize('update', $goal);
        $goal->update($r->validated());

        return new GoalResource($goal);
    }

    public function destroy(Goal $goal)
    {
        Gate::authorize('delete', $goal);
        $goal->delete();

        return response()->noContent();
    }
}
