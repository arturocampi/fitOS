<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FoodServingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $resource = $this->route('serving') ?? $this->route('food');

        return $resource && $this->user()->can('update', $resource);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }
    }

    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'name' => [$required, 'string', 'max:100'],
            'grams' => [$required, 'numeric', 'gt:0', 'max:100000', 'decimal:0,3'],
        ];
    }
}
