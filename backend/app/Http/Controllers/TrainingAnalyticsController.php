<?php

namespace App\Http\Controllers;

use App\Http\Requests\TrainingAnalyticsRequest;
use App\Http\Resources\TrainingAnalyticsResource;
use App\Http\Resources\TrainingRecordsResource;
use App\Services\TrainingAnalyticsService;

class TrainingAnalyticsController extends Controller
{
    public function __construct(private TrainingAnalyticsService $service)
    {
    }

    public function analytics(TrainingAnalyticsRequest $request)
    {
        return new TrainingAnalyticsResource(
            $this->service->analytics($request->user(), $request->validated())
        );
    }

    public function records(TrainingAnalyticsRequest $request)
    {
        return new TrainingRecordsResource(
            $this->service->records($request->user(), $request->validated())
        );
    }
}
