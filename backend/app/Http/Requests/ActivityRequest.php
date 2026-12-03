<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class ActivityRequest extends FormRequest
{
    protected function record(): mixed
    {
        return $this->route('step') ?? $this->route('cardio') ?? $this->route('sleep');
    }

    public function authorize(): bool
    {
        return ! $this->record() || $this->user()->can('update', $this->record());
    }

    protected function commonRules(bool $idempotent = false): array
    {
        return [
            'source_type' => ['sometimes', Rule::in(['manual'])],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            ...($idempotent ? ['client_request_id' => $this->isMethod('POST') ? ['required', 'uuid'] : ['prohibited']] : []),
        ];
    }

    protected function instantRules(): array
    {
        return [$this->isMethod('POST') ? 'required' : 'sometimes', 'date', 'after_or_equal:1900-01-01', 'before_or_equal:now', 'regex:/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/'];
    }
}
