<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrainingPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! $this->route('plan') || $this->user()->can('update', $this->route('plan'));
    }

    protected function prepareForValidation(): void
    {
        foreach (['name', 'description'] as $key) {
            if (is_string($this->input($key))) {
                $this->merge([$key => trim($this->input($key))]);
            }
        }
    }

    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';
        $unique = Rule::unique('training_plans', 'name')->where('user_id', $this->user()->id);
        if ($plan = $this->route('plan')) {
            $unique->ignore($plan->id);
        }

        return [
            'name' => [$required, 'string', 'max:150', $unique],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['sometimes', Rule::in(['draft', 'active', 'archived'])],
        ];
    }
}
