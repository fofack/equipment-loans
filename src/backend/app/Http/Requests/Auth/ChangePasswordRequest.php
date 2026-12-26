<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ChangePasswordRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password:sanctum'],
            // Entre 8 et 72 caractères, avec des lettres et des chiffres.
            'password' => [
                'required', 'string', 'confirmed', 'different:current_password',
                Password::defaults(),
            ],
        ];
    }
}
