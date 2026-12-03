<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FoodIntakeItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $resource = $this->route('item') ?? $this->route('intake');

        return $resource && $this->user()->can('update', $resource);
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('food_serving_id') === '') {
            $this->merge(['food_serving_id' => null]);
        }
    }

    public function rules(): array
    {
        if (! $this->isMethod('POST')) {
            return ['grams' => ['required', 'numeric', 'min:0.001', 'max:100000', 'decimal:0,3']];
        }

        return [
            'food_id' => ['required', 'integer', 'exists:foods,id'],
            'food_serving_id' => ['nullable', 'integer', 'exists:food_servings,id'],
            'grams' => ['required', 'numeric', 'min:0.001', 'max:100000', 'decimal:0,3'],
        ];
    }
}
