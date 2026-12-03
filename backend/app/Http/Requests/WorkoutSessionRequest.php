<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WorkoutSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! $this->route('session') || $this->user()->can('update', $this->route('session'));
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('notes'))) {
            $this->merge(['notes' => trim($this->input('notes'))]);
        }
    }

    public function rules(): array
    {
        $instant = ['date', 'after_or_equal:1900-01-01', 'before_or_equal:now', 'regex:/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/'];
        if ($this->isMethod('POST')) {
            return [
                'training_day_id' => [
                    'nullable',
                    'integer',
                    Rule::exists('training_days', 'id')->where(fn ($query) => $query->whereIn(
                        'training_plan_id',
                        $this->user()->trainingPlans()->select('id')
                    )),
                ],
                'client_request_id' => ['required', 'uuid'],
                'started_at' => ['nullable', ...$instant],
                'notes' => ['nullable', 'string', 'max:5000'],
            ];
        }

        return [
            'started_at' => ['sometimes', ...$instant],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            $session = $this->route('session');
            if ($session && $session->status !== 'in_progress') {
                $validator->errors()->add('session', 'Reabre la sesión antes de editarla.');
            }
        }];
    }
}
