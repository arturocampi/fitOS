<?php

namespace App\Http\Controllers;

use App\Http\Requests\MyFitnessPalImportRequest;
use App\Services\MyFitnessPalImportService;

class MyFitnessPalImportController extends Controller
{
    public function preview(MyFitnessPalImportRequest $request, MyFitnessPalImportService $service)
    {
        return ['data' => $service->preview($request->user(), $request->file('files'), $this->weightUnit($request))];
    }

    public function confirm(MyFitnessPalImportRequest $request, MyFitnessPalImportService $service)
    {
        return ['data' => $service->confirm(
            $request->user(),
            $request->file('files'),
            $this->weightUnit($request),
            $request->validated('preview_token')
        )];
    }

    private function weightUnit(MyFitnessPalImportRequest $request): string
    {
        return $request->user()->profile?->unit_system === 'imperial' ? 'lb' : 'kg';
    }
}
