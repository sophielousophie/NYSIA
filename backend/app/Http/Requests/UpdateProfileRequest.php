<?php

namespace App\Http\Requests;

class UpdateProfileRequest extends ApiRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['prohibited'],
            'is_active' => ['prohibited'],
            'role' => ['prohibited'],
            'email_verified_at' => ['prohibited'],
        ];
    }
}
