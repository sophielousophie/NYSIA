<?php

namespace App\Http\Requests;

class ChangePasswordRequest extends ApiRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'max:1024'],
            'password' => $this->passwordRules(),
        ];
    }
}
