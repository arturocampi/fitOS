<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_array($this->input('imported_meal_names'))) {
            $names = $this->input('imported_meal_names');
            foreach ($names as $key => $value) {
                if (is_string($value)) {
                    $names[$key] = trim($value) === '' ? null : trim($value);
                }
            }
            $this->merge(['imported_meal_names' => $names]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'role' => ['prohibited'], 'is_active' => ['prohibited'], 'uses_site_theme' => ['prohibited'],
            'height_cm' => ['nullable', 'numeric', 'gt:0', 'max:300'],
            'birth_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:today'],
            'sex_at_birth' => ['nullable', Rule::in(['female', 'male', 'intersex', 'prefer_not_to_say'])],
            'timezone' => ['sometimes', 'required', 'timezone:all'],
            'unit_system' => ['sometimes', Rule::in(['metric', 'imperial'])],
            'date_format' => ['sometimes', Rule::in(['DD/MM/YYYY', 'MM/DD/YYYY'])],
            'theme' => ['sometimes', 'required', Rule::in(['dark', 'light'])],
            'imported_meal_names' => ['sometimes', 'array', 'max:1000'],
            'imported_meal_names.*' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            if (! is_array($this->input('imported_meal_names'))) {
                return;
            }
            $allowed = $this->user()->nutritionMealSummaries()->distinct()->pluck('meal_name')->all();
            $allowed = array_merge($allowed, array_keys($this->user()->profile?->imported_meal_names ?? []));
            foreach (array_keys($this->input('imported_meal_names')) as $name) {
                if (! in_array((string) $name, $allowed, true)) {
                    $validator->errors()->add('imported_meal_names', 'Solo puedes personalizar nombres de comidas que hayas importado en tu cuenta.');
                    break;
                }
            }
        }];
    }
}
