<?php

namespace App\Http\Requests;

use App\Domain\Nutrition;
use Illuminate\Foundation\Http\FormRequest;

class NutritionTargetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! $this->route('target') || $this->user()->can('update', $this->route('target'));
    }

    protected function prepareForValidation(): void
    {
        foreach (['ends_on', ...array_keys(Nutrition::FIELDS)] as $key) {
            if ($this->input($key) === '') {
                $this->merge([$key => null]);
            }
        }
    }

    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'starts_on' => [$required, 'date_format:Y-m-d', 'after_or_equal:1900-01-01'],
            'ends_on' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01'],
            'energy_kcal' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:50000', 'decimal:0,2'],
            'protein_g' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:2000', 'decimal:0,3'],
            'carbohydrates_g' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:5000', 'decimal:0,3'],
            'fat_g' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:2000', 'decimal:0,3'],
            'fiber_g' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:1000', 'decimal:0,3'],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            $target = $this->route('target');
            $starts = $this->input('starts_on', $target?->starts_on?->format('Y-m-d'));
            $ends = $this->exists('ends_on')
                ? $this->input('ends_on')
                : $target?->ends_on?->format('Y-m-d');
            if ($starts && $ends && $ends < $starts) {
                $validator->errors()->add('ends_on', 'La fecha final no puede ser anterior a la inicial.');
            }

            $values = [];
            foreach (array_keys(Nutrition::FIELDS) as $field) {
                $values[] = $this->exists($field) ? $this->input($field) : $target?->{$field};
            }
            if (! collect($values)->contains(fn ($value) => $value !== null && $value !== '')) {
                $validator->errors()->add('energy_kcal', 'Introduce al menos un objetivo nutricional.');
            }
        }];
    }
}
