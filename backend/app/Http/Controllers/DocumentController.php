<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentRequest;
use App\Http\Requests\ListRequest;
use App\Http\Resources\DocumentResource;
use App\Models\MeasurementDocument;
use App\Services\DocumentService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function __construct(private DocumentService $service)
    {
    }

    public function index(ListRequest $r)
    {
        return DocumentResource::collection($r->user()->documents()->orderByDesc('id')->paginate($r->integer('per_page', 20)));
    }

    public function store(DocumentRequest $r)
    {
        return new DocumentResource($this->service->upload($r->user(), $r->file('file'), $r->input('body_measurement_id')));
    }

    public function show(MeasurementDocument $document)
    {
        Gate::authorize('view', $document);

        return new DocumentResource($document);
    }

    public function update(DocumentRequest $r, MeasurementDocument $document)
    {
        Gate::authorize('update', $document);
        $data = $r->safe()->only(['body_measurement_id', 'status']);
        if (array_key_exists('body_measurement_id', $data) && $data['body_measurement_id'] != $document->body_measurement_id && ($data['status'] ?? null) !== 'completed') {
            $data['status'] = 'review_required';
        }
        $document->update($data);

        return new DocumentResource($document);
    }

    public function destroy(MeasurementDocument $document)
    {
        Gate::authorize('delete', $document);
        $this->service->delete($document);

        return response()->noContent();
    }

    public function download(MeasurementDocument $document)
    {
        Gate::authorize('view', $document);

        return Storage::disk('private')->download($document->storage_path, $document->original_name, ['Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store', 'Content-Security-Policy' => "default-src 'none'; sandbox"]);
    }
}
