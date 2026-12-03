<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActivitySummaryRequest;
use App\Services\ActivityService;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivitySummaryController extends Controller
{
    public function __invoke(ActivitySummaryRequest $request, ActivityService $service)
    {
        return new JsonResource($service->summary($request->user(), $request->validated()));
    }
}
