<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class PasswordChangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $byteLimit = function ($attribute, $value, $fail) {
            if (is_string($value) && strlen($value) > 72) {
                $fail('La contraseña no puede superar 72 bytes.');
            }
        };

        return [
            'current_password' => ['required', 'string', 'max:72', $byteLimit],
            'password' => ['required', 'string', 'max:72', $byteLimit, 'confirmed', 'different:current_password', Password::min(12)->letters()->numbers()],
            'id' => ['prohibited'], 'user_id' => ['prohibited'], 'owner_id' => ['prohibited'],
            'role' => ['prohibited'], 'is_active' => ['prohibited'], 'admin_version' => ['prohibited'],
            'email' => ['prohibited'], 'name' => ['prohibited'], 'remember_token' => ['prohibited'],
        ];
    }
}
