<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDocumentRequest;
use App\Http\Requests\UpdateDocumentRequest;
use App\Http\Resources\DocumentResource;
use App\Models\Document;
use App\Services\DocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function __construct(private readonly DocumentService $documents) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Document::class);
        $request->validate(['page' => ['sometimes', 'integer', 'min:1']]);

        return DocumentResource::collection($request->user()->documents()
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(20));
    }

    public function store(StoreDocumentRequest $request): JsonResponse
    {
        Gate::authorize('create', Document::class);
        $document = $this->documents->store(
            $request->user(),
            $request->file('file'),
            $request->safe()->only(['title', 'description']),
        );

        return (new DocumentResource($document))->response()->setStatusCode(201);
    }

    public function show(Document $document): DocumentResource
    {
        Gate::authorize('view', $document);

        return new DocumentResource($document);
    }

    public function update(UpdateDocumentRequest $request, Document $document): DocumentResource
    {
        Gate::authorize('update', $document);
        $document->update($request->safe()->only(['title', 'description']));

        return new DocumentResource($document);
    }

    public function download(Document $document): StreamedResponse
    {
        Gate::authorize('view', $document);
        abort_unless(Storage::disk('documents')->exists($document->path), 404);

        return Storage::disk('documents')->download($document->path, $document->original_name, [
            'Content-Type' => $document->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function destroy(Request $request, Document $document): Response
    {
        Gate::authorize('delete', $document);
        $this->documents->delete($request->user(), $document);

        return response()->noContent();
    }
}
