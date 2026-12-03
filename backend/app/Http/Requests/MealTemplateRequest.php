<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MealTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! $this->route('meal') || $this->user()->can('update', $this->route('meal'));
    }

    protected function prepareForValidation(): void
    {
        foreach (['name', 'notes'] as $key) {
            if (is_string($this->input($key))) {
                $value = trim($this->input($key));
                $this->merge([$key => $key === 'notes' && $value === '' ? null : $value]);
            }
        }
    }

    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'name' => [$required, 'string', 'max:150'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }
}
