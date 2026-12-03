<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentExtractionRequest;
use App\Http\Requests\DocumentImportRequest;
use App\Http\Resources\DocumentResource;
use App\Http\Resources\MeasurementResource;
use App\Models\MeasurementDocument;
use App\Services\DocumentImportService;

class DocumentImportController extends Controller
{
    public function preview(DocumentExtractionRequest $request, MeasurementDocument $document, DocumentImportService $service)
    {
        return ['data' => $service->preview($request->user(), $document)];
    }

    public function confirm(DocumentImportRequest $request, MeasurementDocument $document, DocumentImportService $service)
    {
        $result = $service->confirm($request->user(), $document, $request->validated());

        return response()->json(['data' => [
            'measurement' => new MeasurementResource($result['measurement']),
            'document' => new DocumentResource($result['document']),
            'created' => $result['created'],
            'updated' => $result['updated'],
        ]], $result['created'] ? 201 : 200);
    }
}
