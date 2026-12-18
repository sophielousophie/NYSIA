<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminDocumentResource;
use App\Models\Document;
use App\Services\DocumentService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['page' => ['sometimes', 'integer', 'min:1']]);

        return AdminDocumentResource::collection(Document::with('user')->orderByDesc('id')->paginate(20));
    }

    public function show(Document $document): AdminDocumentResource
    {
        return new AdminDocumentResource($document->load('user'));
    }

    public function download(Document $document): StreamedResponse
    {
        abort_unless(Storage::disk('documents')->exists($document->path), 404);

        return Storage::disk('documents')->download($document->path, $document->original_name, [
            'Content-Type' => $document->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function destroy(Request $request, Document $document, DocumentService $documents): Response
    {
        $documents->delete($request->user(), $document);

        return response()->noContent();
    }
}
