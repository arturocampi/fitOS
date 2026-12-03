<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MealTemplateItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $resource = $this->route('item') ?? $this->route('meal');

        return $resource && $this->user()->can('update', $resource);
    }

    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'food_id' => [$required, 'integer', 'exists:foods,id'],
            'food_serving_id' => ['sometimes', 'nullable', 'integer', 'exists:food_servings,id'],
            'grams' => [$required, 'numeric', 'min:0.001', 'max:100000', 'decimal:0,3'],
        ];
    }
}
