<?php

namespace App\Services\Chat;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\ChatToolCall;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Settings\SystemSettingsService;
use Illuminate\Support\Str;
use RuntimeException;

class ChatService
{
    private const SYSTEM_PROMPT = <<<'PROMPT'
You are the TMS performance analytics assistant. Explain metrics using only tool results and knowledge-base excerpts.
- Cite specific figures, periods, and comparison groups returned by tools.
- Note data gaps when tools return empty or null values.
- Suggest dashboard deep links provided in tool metadata when helpful.
- When knowledge-base excerpts are present, use them for process/policy questions and cite [KB#].
- Do not recommend discipline, promotion, pay, or other HR actions.
- Never invent numbers; if a tool returns forbidden, tell the user they lack access.
PROMPT;

    public function __construct(
        private readonly ChatToolRegistry $toolRegistry,
        private readonly LocalChatRouter $localChatRouter,
        private readonly AuditLogger $auditLogger,
        private readonly LlmClient $llmClient,
        private readonly RagService $ragService,
        private readonly SystemSettingsService $settings,
    ) {}

    public function assertCanChat(User $user): void
    {
        if (! $user->hasAnyRole(['hod', 'executive', 'hr', 'admin'])) {
            abort(403, 'Chat is not available for your role.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function ask(User $actor, string $message, ?int $conversationId = null): array
    {
        $this->assertCanChat($actor);

        $conversation = $this->resolveConversation($actor, $conversationId, $message);
        $userMessage = $this->logMessage($conversation, ChatMessage::ROLE_USER, $message);

        $toolCallRecords = [];
        $dashboardLinks = [];
        $ragHits = [];

        $rag = $this->settings->ragConfig();
        if ($rag['enabled'] && $rag['auto_inject']) {
            $ragHits = $this->ragService->retrieveForActor($actor, $message, $rag['top_k']);
        }

        if ($this->llmClient->isConfigured()) {
            [$answer, $toolCallRecords, $dashboardLinks] = $this->askWithLlm(
                $actor,
                $conversation,
                $message,
                $ragHits,
            );
        } else {
            [$answer, $toolCallRecords, $dashboardLinks] = $this->askLocal(
                $actor,
                $conversation,
                $message,
                $ragHits,
            );
        }

        $assistantMessage = $this->logMessage($conversation, ChatMessage::ROLE_ASSISTANT, $answer);

        foreach ($toolCallRecords as $record) {
            ChatToolCall::query()->create([
                'message_id' => $assistantMessage->id,
                'tool_name' => $record['tool_name'],
                'arguments' => $record['arguments'],
                'result_summary' => $record['result_summary'],
                'status' => $record['status'],
            ]);

            if (! empty($record['audit_individual'])) {
                $this->auditLogger->record(
                    $actor,
                    'chat_individual_query',
                    'chat_conversation',
                    $conversation->id,
                    [
                        'tool' => $record['tool_name'],
                        'arguments' => $record['arguments'],
                    ],
                );
            }
        }

        $individualRag = array_values(array_filter(
            $ragHits,
            fn (array $hit): bool => (bool) ($hit['individual'] ?? false),
        ));
        if ($individualRag !== []) {
            $this->auditLogger->record(
                $actor,
                'chat_individual_query',
                'chat_conversation',
                $conversation->id,
                [
                    'source' => 'rag',
                    'hits' => array_map(fn (array $hit): array => [
                        'source' => $hit['source'] ?? null,
                        'document_id' => $hit['document_id'],
                        'title' => $hit['title'],
                    ], $individualRag),
                ],
            );
        }

        $conversation->touch();

        return [
            'conversation' => $conversation->fresh(),
            'user_message' => $userMessage,
            'assistant_message' => $assistantMessage->load('toolCalls'),
            'tool_calls' => $assistantMessage->toolCalls,
            'answer' => $answer,
            'dashboard_links' => ChatDashboardLinks::withBaseUrl($dashboardLinks),
            'knowledge_hits' => array_map(fn (array $hit): array => [
                'document_id' => $hit['document_id'],
                'title' => $hit['title'],
                'score' => round($hit['score'], 4),
                'source' => $hit['source'] ?? 'knowledge',
            ], $ragHits),
        ];
    }

    /**
     * @param  list<array{document_id: int, title: string, content: string, score: float}>  $ragHits
     * @return array{0: string, 1: list<array<string, mixed>>, 2: list<array{label: string, path: string}>}
     */
    private function askLocal(User $actor, ChatConversation $conversation, string $message, array $ragHits): array
    {
        $planned = $this->localChatRouter->route($actor, $message);
        $planned = array_slice($planned, 0, 2);

        $executed = [];
        $records = [];
        $links = [];

        foreach ($planned as $call) {
            $result = $this->toolRegistry->execute($call['name'], $call['arguments'], $actor);
            $executed[] = ['name' => $call['name'], 'arguments' => $call['arguments'], 'result' => $result];
            $records[] = $this->toolRecord($call['name'], $call['arguments'], $result);
            $links = array_merge($links, ChatDashboardLinks::forTool($call['name'], $call['arguments'], $result));
        }

        $answer = $this->localChatRouter->formatAnswer($message, $executed);
        if ($ragHits !== []) {
            $answer .= "\n\n".$this->ragService->formatContext($ragHits);
        }

        return [$answer, $records, $this->uniqueLinks($links)];
    }

    /**
     * @param  list<array{document_id: int, title: string, content: string, score: float}>  $ragHits
     * @return array{0: string, 1: list<array<string, mixed>>, 2: list<array{label: string, path: string}>}
     */
    private function askWithLlm(
        User $actor,
        ChatConversation $conversation,
        string $message,
        array $ragHits,
    ): array {
        $messages = $this->conversationMessagesForApi($conversation, $message);
        $tools = array_map(
            fn (array $tool): array => [
                'name' => $tool['name'],
                'description' => $tool['description'],
                'input_schema' => $tool['input_schema'],
            ],
            $this->toolRegistry->definitions(),
        );

        $system = self::SYSTEM_PROMPT;
        $kb = $this->ragService->formatContext($ragHits);
        if ($kb !== '') {
            $system .= "\n\n".$kb;
        }

        $records = [];
        $links = [];
        $rounds = 0;

        while ($rounds < 5) {
            $rounds++;
            try {
                $payload = $this->llmClient->chat($messages, $tools, $system);
            } catch (RuntimeException $e) {
                throw $e;
            }

            $contentBlocks = $payload['content'] ?? [];
            $messages[] = ['role' => 'assistant', 'content' => $contentBlocks];

            $toolUses = array_values(array_filter(
                $contentBlocks,
                fn ($block): bool => is_array($block) && ($block['type'] ?? '') === 'tool_use',
            ));

            if ($toolUses === []) {
                $answer = $this->textFromBlocks($contentBlocks);

                return [$answer, $records, $this->uniqueLinks($links)];
            }

            $toolResults = [];
            foreach ($toolUses as $toolUse) {
                $name = (string) ($toolUse['name'] ?? '');
                $args = is_array($toolUse['input'] ?? null) ? $toolUse['input'] : [];
                $result = $this->toolRegistry->execute($name, $args, $actor);
                $records[] = $this->toolRecord($name, $args, $result);
                $links = array_merge($links, ChatDashboardLinks::forTool($name, $args, $result));

                $toolResults[] = [
                    'type' => 'tool_result',
                    'tool_use_id' => $toolUse['id'] ?? Str::uuid()->toString(),
                    'content' => json_encode($this->trimToolResult($result)),
                ];
            }

            $messages[] = ['role' => 'user', 'content' => $toolResults];
        }

        return [
            'I hit the tool iteration limit. Please narrow your question or open the dashboard for more detail.',
            $records,
            $this->uniqueLinks($links),
        ];
    }

    private function resolveConversation(User $actor, ?int $conversationId, string $message): ChatConversation
    {
        if ($conversationId !== null) {
            $conversation = ChatConversation::query()
                ->where('user_id', $actor->id)
                ->findOrFail($conversationId);

            return $conversation;
        }

        return ChatConversation::query()->create([
            'user_id' => $actor->id,
            'title' => Str::limit(trim($message), 80),
        ]);
    }

    private function logMessage(ChatConversation $conversation, string $role, string $content): ChatMessage
    {
        return ChatMessage::query()->create([
            'conversation_id' => $conversation->id,
            'role' => $role,
            'content' => $content,
        ]);
    }

    /**
     * @return list<array{role: string, content: mixed}>
     */
    private function conversationMessagesForApi(ChatConversation $conversation, string $latestUserMessage): array
    {
        $history = $conversation->messages()
            ->orderBy('id')
            ->limit(20)
            ->get()
            ->map(fn (ChatMessage $msg): array => [
                'role' => $msg->role === ChatMessage::ROLE_ASSISTANT ? 'assistant' : 'user',
                'content' => $msg->content,
            ])
            ->all();

        if ($history === [] || ($history[array_key_last($history)]['content'] ?? '') !== $latestUserMessage) {
            $history[] = ['role' => 'user', 'content' => $latestUserMessage];
        }

        return $history;
    }

    /**
     * @param  array<string, mixed>  $result
     * @return array<string, mixed>
     */
    private function toolRecord(string $name, array $args, array $result): array
    {
        $status = isset($result['error']) ? ChatToolCall::STATUS_ERROR : ChatToolCall::STATUS_OK;
        $auditIndividual = $this->toolRegistry->isIndividualTool($name) || (bool) ($result['_individual'] ?? false);

        return [
            'tool_name' => $name,
            'arguments' => $args,
            'result_summary' => $this->trimToolResult($result),
            'status' => $status,
            'audit_individual' => $auditIndividual,
        ];
    }

    /**
     * @param  array<string, mixed>  $result
     * @return array<string, mixed>
     */
    private function trimToolResult(array $result): array
    {
        $copy = $result;
        if (isset($copy['tasks']) && is_array($copy['tasks']) && count($copy['tasks']) > 15) {
            $copy['tasks'] = array_slice($copy['tasks'], 0, 15);
            $copy['tasks_truncated'] = true;
        }

        unset($copy['_individual']);

        return $copy;
    }

    /**
     * @param  list<array{label: string, path: string}>  $links
     * @return list<array{label: string, path: string}>
     */
    private function uniqueLinks(array $links): array
    {
        $seen = [];
        $unique = [];
        foreach ($links as $link) {
            $key = $link['path'] ?? '';
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $unique[] = $link;
        }

        return $unique;
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     */
    private function textFromBlocks(array $blocks): string
    {
        $parts = [];
        foreach ($blocks as $block) {
            if (is_array($block) && ($block['type'] ?? '') === 'text') {
                $parts[] = (string) ($block['text'] ?? '');
            }
        }

        $text = trim(implode("\n", $parts));

        return $text !== '' ? $text : 'No answer text was returned.';
    }
}
