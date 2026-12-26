<?php

namespace App\Http\Requests\Members;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ActivateAccountRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            // Jeton présent dans le lien d'activation, après « #token= ».
            'token' => ['required', 'string'],
            // Entre 8 et 72 caractères, avec des lettres et des chiffres.
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }
}
