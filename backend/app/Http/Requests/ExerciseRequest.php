<?php

namespace App\Http\Requests;

use App\Domain\ExerciseTaxonomy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExerciseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! $this->route('exercise') || $this->user()->can('update', $this->route('exercise'));
    }

    protected function prepareForValidation(): void
    {
        foreach (['name', 'instructions'] as $key) {
            if (is_string($this->input($key))) {
                $this->merge([$key => trim($this->input($key))]);
            }
        }
    }

    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';
        $uniqueName = Rule::unique('exercises', 'name')->where('user_id', $this->user()->id);
        if ($exercise = $this->route('exercise')) {
            $uniqueName->ignore($exercise->id);
        }

        return [
            'name' => [$required, 'string', 'max:150', $uniqueName],
            'primary_muscle_group' => [$required, Rule::in(array_keys(ExerciseTaxonomy::MUSCLE_GROUPS))],
            'equipment' => [$required, Rule::in(array_keys(ExerciseTaxonomy::EQUIPMENT))],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
