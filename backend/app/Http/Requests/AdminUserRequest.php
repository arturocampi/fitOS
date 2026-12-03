<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin' && $this->user()->is_active;
    }

    public function rules(): array
    {
        return [
            'role' => ['required_without:is_active', Rule::in(['admin', 'user'])],
            'is_active' => ['required_without:role', 'boolean'],
            'expected_version' => ['required', 'integer', 'min:0'],
            'name' => ['prohibited'], 'email' => ['prohibited'], 'password' => ['prohibited'],
        ];
    }
}
