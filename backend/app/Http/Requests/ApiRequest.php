<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

abstract class ApiRequest extends FormRequest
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

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Le champ :attribute est obligatoire.',
            'string' => 'Le champ :attribute doit être du texte.',
            'email' => 'Cette adresse email est invalide.',
            'email.unique' => 'Cette adresse email est déjà utilisée.',
            'confirmed' => 'La confirmation du mot de passe ne correspond pas.',
            'min' => 'Le champ :attribute doit contenir au moins :min caractères.',
            'max.string' => 'Le champ :attribute ne doit pas dépasser :max caractères.',
            'file.max' => 'Le fichier ne doit pas dépasser 10 Mio.',
            'file.file' => 'Le fichier transmis est invalide.',
            'file.required' => 'Un fichier est obligatoire.',
            'prohibited' => 'Le champ :attribute ne peut pas être modifié.',
            'token.size' => 'Ce lien est invalide ou expiré.',
        ];
    }

    /** @return list<mixed> */
    protected function passwordRules(): array
    {
        return ['required', 'string', 'confirmed', Password::min(12), function (string $attribute, mixed $value, \Closure $fail): void {
            if (is_string($value) && strlen($value) > 72) {
                $fail('Le mot de passe ne doit pas dépasser 72 octets.');
            }
        }];
    }
}
