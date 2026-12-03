<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FoodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! $this->route('food') || $this->user()->can('update', $this->route('food'));
    }

    protected function prepareForValidation(): void
    {
        foreach (['name', 'brand'] as $key) {
            if (is_string($this->input($key))) {
                $value = trim($this->input($key));
                $this->merge([$key => $key === 'brand' && $value === '' ? null : $value]);
            }
        }
    }

    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'name' => [$required, 'string', 'max:150'],
            'brand' => ['sometimes', 'nullable', 'string', 'max:150'],
            'energy_kcal' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:10000', 'decimal:0,2'],
            'protein_g' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,3'],
            'carbohydrates_g' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,3'],
            'fat_g' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,3'],
            'fiber_g' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,3'],
        ];
    }
}
