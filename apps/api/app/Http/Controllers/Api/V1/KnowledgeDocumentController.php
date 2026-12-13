<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreKnowledgeDocumentRequest;
use App\Http\Requests\UpdateKnowledgeDocumentRequest;
use App\Http\Resources\KnowledgeDocumentResource;
use App\Models\KnowledgeDocument;
use App\Services\Chat\RagService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class KnowledgeDocumentController extends Controller
{
    public function __construct(
        private readonly RagService $ragService,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', KnowledgeDocument::class);

        $docs = KnowledgeDocument::query()
            ->orderByDesc('updated_at')
            ->paginate(25);

        return KnowledgeDocumentResource::collection($docs);
    }

    public function store(StoreKnowledgeDocumentRequest $request): KnowledgeDocumentResource
    {
        $this->authorize('create', KnowledgeDocument::class);

        $document = KnowledgeDocument::query()->create([
            'title' => $request->validated('title'),
            'body' => $request->validated('body'),
            'source_type' => $request->validated('source_type', KnowledgeDocument::SOURCE_MANUAL),
            'status' => KnowledgeDocument::STATUS_INDEXING,
            'created_by' => $request->user()?->id,
        ]);

        $document = $this->ragService->ingest($document);

        return new KnowledgeDocumentResource($document);
    }

    public function show(KnowledgeDocument $knowledgeDocument): KnowledgeDocumentResource
    {
        $this->authorize('view', $knowledgeDocument);

        return (new KnowledgeDocumentResource($knowledgeDocument))->includeBody();
    }

    public function update(
        UpdateKnowledgeDocumentRequest $request,
        KnowledgeDocument $knowledgeDocument,
    ): KnowledgeDocumentResource {
        $this->authorize('update', $knowledgeDocument);

        $knowledgeDocument->fill($request->validated());
        $knowledgeDocument->save();

        if ($request->filled('body') || $request->filled('title')) {
            $knowledgeDocument = $this->ragService->ingest($knowledgeDocument->fresh() ?? $knowledgeDocument);
        }

        return new KnowledgeDocumentResource($knowledgeDocument);
    }

    public function destroy(KnowledgeDocument $knowledgeDocument): Response
    {
        $this->authorize('delete', $knowledgeDocument);
        $knowledgeDocument->delete();

        return response()->noContent();
    }

    public function reindex(KnowledgeDocument $knowledgeDocument): KnowledgeDocumentResource
    {
        $this->authorize('update', $knowledgeDocument);

        $document = $this->ragService->ingest($knowledgeDocument);

        return new KnowledgeDocumentResource($document);
    }

    public function search(): JsonResponse
    {
        $this->authorize('viewAny', KnowledgeDocument::class);

        $query = trim((string) request('q', ''));
        $hits = $query === '' ? [] : $this->ragService->retrieve($query, 8);

        return response()->json(['data' => $hits]);
    }
}
