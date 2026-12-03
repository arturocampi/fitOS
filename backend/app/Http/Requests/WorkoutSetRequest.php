<?php

namespace App\Http\Requests;

use App\Models\WorkoutSession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WorkoutSetRequest extends FormRequest
{
    public function authorize(): bool
    {
        $resource = $this->route('workoutSet') ?? $this->route('workoutExercise');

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
        return [
            'client_request_id' => $this->isMethod('POST') ? ['required', 'uuid'] : ['prohibited'],
            'set_type' => [$this->isMethod('POST') ? 'required' : 'sometimes', Rule::in(['warmup', 'working', 'drop', 'failure'])],
            'load_kg' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:1000000'],
            'repetitions' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:10000'],
            'effort_type' => ['sometimes', 'nullable', Rule::in(['rir', 'rpe'])],
            'effort_value' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:10'],
            'rest_seconds' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:86400'],
            'is_completed' => ['sometimes', 'boolean'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            $set = $this->route('workoutSet');
            if ($this->workoutSession()->status !== 'in_progress') {
                $validator->errors()->add('session', 'Reabre la sesión antes de modificar sus series.');
            }

            $completed = $this->input('is_completed', $set?->is_completed ?? false);
            $repetitions = $this->input('repetitions', $set?->repetitions);
            if ($completed && $repetitions === null) {
                $validator->errors()->add('repetitions', 'Indica las repeticiones antes de completar la serie.');
            }

            $type = $this->input('effort_type', $set?->effort_type);
            $value = $this->input('effort_value', $set?->effort_value);
            if (($type === null) !== ($value === null)) {
                $validator->errors()->add('effort_value', 'Tipo y valor de esfuerzo deben indicarse juntos.');
            }
            if ($type === 'rir' && is_numeric($value) && (float) $value > 5) {
                $validator->errors()->add('effort_value', 'El RIR debe estar entre 0 y 5.');
            }
        }];
    }

    private function workoutSession(): WorkoutSession
    {
        if ($set = $this->route('workoutSet')) {
            return $set->workoutExercise->session;
        }

        return $this->route('workoutExercise')->session;
    }
}
