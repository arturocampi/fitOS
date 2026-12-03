<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FoodIntakeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! $this->route('intake') || $this->user()->can('update', $this->route('intake'));
    }

    protected function prepareForValidation(): void
    {
        foreach (['name', 'notes'] as $key) {
            if (is_string($this->input($key))) {
                $value = trim($this->input($key));
                $this->merge([$key => $value === '' ? null : $value]);
            }
        }
        if ($this->input('food_serving_id') === '') {
            $this->merge(['food_serving_id' => null]);
        }
    }

    public function rules(): array
    {
        $instant = ['date', 'after_or_equal:1900-01-01', 'before_or_equal:now', 'regex:/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/'];
        if (! $this->isMethod('POST')) {
            return [
                'consumed_at' => ['sometimes', ...$instant],
                'meal_type' => ['sometimes', Rule::in(['breakfast', 'lunch', 'dinner', 'snack', 'other'])],
                'name' => ['sometimes', 'nullable', 'string', 'max:150'],
                'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            ];
        }

        return [
            'client_request_id' => ['required', 'uuid'],
            'source_type' => ['required', Rule::in(['food', 'meal'])],
            'food_id' => ['required_if:source_type,food', 'exclude_unless:source_type,food', 'integer', 'exists:foods,id'],
            'food_serving_id' => ['exclude_unless:source_type,food', 'nullable', 'integer', 'exists:food_servings,id'],
            'grams' => ['required_if:source_type,food', 'exclude_unless:source_type,food', 'numeric', 'min:0.001', 'max:100000', 'decimal:0,3'],
            'meal_template_id' => ['required_if:source_type,meal', 'exclude_unless:source_type,meal', 'integer', 'exists:meal_templates,id'],
            'consumed_at' => ['required', ...$instant],
            'meal_type' => ['required', Rule::in(['breakfast', 'lunch', 'dinner', 'snack', 'other'])],
            'name' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
