<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\Gate;

class UpdateDocumentRequest extends ApiRequest
{
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('document'));

        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'file' => ['prohibited'],
            'user_id' => ['prohibited'],
            'status' => ['prohibited'],
            'path' => ['prohibited'],
        ];
    }
}
