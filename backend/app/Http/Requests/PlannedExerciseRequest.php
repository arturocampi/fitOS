<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlannedExerciseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $resource = $this->route('plannedExercise') ?? $this->route('day');

        return $resource && $this->user()->can('update', $resource);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('notes'))) {
            $this->merge(['notes' => trim($this->input('notes'))]);
        }
    }

    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'exercise_id' => [$required, 'integer', Rule::exists('exercises', 'id')->where(fn ($query) => $query->where('user_id', $this->user()->id))],
            'target_sets' => [$required, 'integer', 'min:1', 'max:100'],
            'target_reps_min' => [$required, 'integer', 'min:1', 'max:1000'],
            'target_reps_max' => [$required, 'integer', 'min:1', 'max:1000'],
            'target_load_kg' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'effort_type' => ['nullable', Rule::in(['rir', 'rpe'])],
            'target_effort' => ['nullable', 'numeric', 'min:0', 'max:10', 'required_with:effort_type'],
            'rest_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            $planned = $this->route('plannedExercise');
            $minimum = $this->input('target_reps_min', $planned?->target_reps_min);
            $maximum = $this->input('target_reps_max', $planned?->target_reps_max);
            if (is_numeric($minimum) && is_numeric($maximum) && (int) $maximum < (int) $minimum) {
                $validator->errors()->add('target_reps_max', 'Las repeticiones máximas deben ser iguales o mayores que las mínimas.');
            }

            $type = $this->input('effort_type', $planned?->effort_type);
            $effort = $this->input('target_effort', $planned?->target_effort);
            if ($type === 'rir' && is_numeric($effort) && (float) $effort > 5) {
                $validator->errors()->add('target_effort', 'El RIR debe estar entre 0 y 5.');
            }
            if ($type === null && $effort !== null) {
                $validator->errors()->add('effort_type', 'Selecciona RIR o RPE.');
            }
        }];
    }
}
