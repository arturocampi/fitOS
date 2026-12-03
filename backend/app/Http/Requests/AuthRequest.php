<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class AuthRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        $register = $this->routeIs('register');
        $byteLimit = function ($attribute, $value, $fail) {
            if (is_string($value) && strlen($value) > 72) {
                $fail('La contraseña no puede superar 72 bytes.');
            }
        };

        return ['role' => ['prohibited'], 'is_active' => ['prohibited'],
            'email' => ['required', 'string', 'email', 'max:254', ...($register ? ['unique:users,email'] : [])],
            'password' => $register ? ['required', 'string', 'max:72', $byteLimit, 'confirmed', Password::min(12)->letters()->numbers()] : ['required', 'string', 'max:72', $byteLimit],
            ...($register ? ['name' => ['required', 'string', 'max:100']] : ['remember' => ['sometimes', 'boolean']])];
    }
}
