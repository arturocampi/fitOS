<?php

namespace App\Http\Requests;

use App\Models\WorkoutSession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WorkoutExerciseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $resource = $this->route('workoutExercise') ?? $this->route('session');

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
            'exercise_id' => [
                $this->isMethod('POST') ? 'required' : 'sometimes',
                'integer',
                Rule::exists('exercises', 'id')->where(fn ($query) => $query->where('user_id', $this->user()->id)),
            ],
            'client_request_id' => $this->isMethod('POST') ? ['required', 'uuid'] : ['prohibited'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            if ($this->workoutSession()->status !== 'in_progress') {
                $validator->errors()->add('session', 'Reabre la sesión antes de modificar sus ejercicios.');
            }
        }];
    }

    private function workoutSession(): WorkoutSession
    {
        return $this->route('session') ?? $this->route('workoutExercise')->session;
    }
}
