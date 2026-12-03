<?php

namespace App\Http\Requests;

use App\Domain\Metrics;

class DocumentImportRequest extends DocumentExtractionRequest
{
    public function rules(): array
    {
        return [
            'preview_token' => ['required', 'string', 'max:2000'],
            'review_confirmed' => ['required', 'accepted'],
            'complete_linked' => ['sometimes', 'boolean'],
            'measured_at' => ['required', 'date', 'after_or_equal:1900-01-01', 'before_or_equal:now', 'regex:/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/'],
            'notes' => ['nullable', 'string', 'max:5000'],
            ...Metrics::rules(),
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            if (! collect($this->only(array_keys(Metrics::UNITS)))->contains(fn ($value) => $value !== null && $value !== '')) {
                $validator->errors()->add('weight_kg', 'Introduce al menos una métrica revisada.');
            }
        }];
    }
}
