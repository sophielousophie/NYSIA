<?php

namespace App\Http\Requests;

use App\Rules\SupportedDocument;

class StoreDocumentRequest extends ApiRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'file' => ['bail', 'required', 'file', 'max:10240', new SupportedDocument],
            'user_id' => ['prohibited'],
            'status' => ['prohibited'],
            'path' => ['prohibited'],
        ];
    }
}
