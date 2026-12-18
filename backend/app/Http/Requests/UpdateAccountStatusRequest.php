<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\Gate;

class UpdateAccountStatusRequest extends ApiRequest
{
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('user'));

        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
            'role' => ['prohibited'],
            'name' => ['prohibited'],
            'email' => ['prohibited'],
            'password' => ['prohibited'],
            'email_verified_at' => ['prohibited'],
        ];
    }
}
