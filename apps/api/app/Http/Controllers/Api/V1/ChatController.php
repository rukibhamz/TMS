<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreChatMessageRequest;
use App\Http\Resources\ChatConversationResource;
use App\Http\Resources\ChatMessageResource;
use App\Models\ChatConversation;
use App\Services\Chat\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ChatController extends Controller
{
    public function __construct(private readonly ChatService $chatService) {}

    public function store(StoreChatMessageRequest $request): JsonResponse
    {
        $this->authorize('create', ChatConversation::class);

        $result = $this->chatService->ask(
            $request->user(),
            $request->string('message')->toString(),
            $request->filled('conversation_id') ? $request->integer('conversation_id') : null,
        );

        return response()->json([
            'data' => [
                'conversation' => new ChatConversationResource($result['conversation']),
                'user_message' => new ChatMessageResource($result['user_message']),
                'assistant_message' => new ChatMessageResource($result['assistant_message']),
                'answer' => $result['answer'],
                'dashboard_links' => $result['dashboard_links'],
                'knowledge_hits' => $result['knowledge_hits'] ?? [],
            ],
        ]);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', ChatConversation::class);

        $conversations = ChatConversation::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('updated_at')
            ->paginate(25);

        return ChatConversationResource::collection($conversations);
    }

    public function show(Request $request, ChatConversation $conversation): ChatConversationResource
    {
        $this->authorize('view', $conversation);

        $conversation->load(['messages.toolCalls']);

        return new ChatConversationResource($conversation);
    }
}