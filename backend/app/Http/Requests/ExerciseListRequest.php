<?php

namespace App\Http\Requests;

use App\Domain\ExerciseTaxonomy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExerciseListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('q'))) {
            $this->merge(['q' => trim($this->input('q'))]);
        }
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['sometimes', Rule::in(['active', 'archived', 'all'])],
            'muscle_group' => ['nullable', Rule::in(array_keys(ExerciseTaxonomy::MUSCLE_GROUPS))],
            'equipment' => ['nullable', Rule::in(array_keys(ExerciseTaxonomy::EQUIPMENT))],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
