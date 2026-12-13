<?php

namespace App\Services\Chat;

use App\Services\Settings\SystemSettingsService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class LlmClient
{
    public function __construct(
        private readonly SystemSettingsService $settings,
    ) {}

    public function provider(): string
    {
        return $this->settings->llmConfig()['provider'];
    }

    public function isConfigured(): bool
    {
        $cfg = $this->settings->llmConfig();

        return $cfg['provider'] !== 'none' && filled($cfg['api_key']);
    }

    /**
     * @param  list<array{role: string, content: mixed}>  $messages
     * @param  list<array<string, mixed>>  $tools Anthropic-style tool defs
     * @return array{content: list<array<string, mixed>>, stop_reason?: string}
     */
    public function chat(array $messages, array $tools, string $systemPrompt): array
    {
        $cfg = $this->settings->llmConfig();

        return match ($cfg['provider']) {
            'anthropic' => $this->chatAnthropic($cfg, $messages, $tools, $systemPrompt),
            'openai', 'openai_compatible', 'azure_openai' => $this->chatOpenAiCompatible(
                $cfg,
                $messages,
                $tools,
                $systemPrompt,
            ),
            default => throw new RuntimeException('No LLM provider configured.'),
        };
    }

    /**
     * @return list<float>|null
     */
    public function embed(string $text): ?array
    {
        $cfg = $this->settings->llmConfig();
        if (! filled($cfg['api_key'])) {
            return null;
        }

        if ($cfg['provider'] === 'anthropic') {
            // Anthropic has no embeddings API; use OpenAI-compatible base if set, else skip.
            if (! filled($cfg['base_url']) || str_contains((string) $cfg['base_url'], 'anthropic.com')) {
                return null;
            }
        }

        $base = rtrim((string) ($cfg['base_url'] ?: 'https://api.openai.com/v1'), '/');
        $url = $cfg['provider'] === 'azure_openai'
            ? $base.'/embeddings?api-version='.urlencode((string) $cfg['azure_api_version'])
            : $base.'/embeddings';

        $headers = $cfg['provider'] === 'azure_openai'
            ? ['api-key' => (string) $cfg['api_key'], 'content-type' => 'application/json']
            : [
                'Authorization' => 'Bearer '.$cfg['api_key'],
                'content-type' => 'application/json',
            ];

        $response = Http::timeout(45)
            ->withHeaders($headers)
            ->post($url, [
                'model' => $cfg['embedding_model'] ?: 'text-embedding-3-small',
                'input' => Str::limit($text, 7000, ''),
            ]);

        if (! $response->successful()) {
            return null;
        }

        $vector = $response->json('data.0.embedding');

        return is_array($vector) ? array_map('floatval', $vector) : null;
    }

    /**
     * @param  array<string, mixed>  $cfg
     * @param  list<array{role: string, content: mixed}>  $messages
     * @param  list<array<string, mixed>>  $tools
     * @return array{content: list<array<string, mixed>>, stop_reason?: string}
     */
    private function chatAnthropic(array $cfg, array $messages, array $tools, string $systemPrompt): array
    {
        $response = Http::timeout(60)
            ->withHeaders([
                'x-api-key' => (string) $cfg['api_key'],
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json',
            ])
            ->post(rtrim((string) $cfg['base_url'], '/').'/v1/messages', [
                'model' => (string) $cfg['model'],
                'max_tokens' => 2048,
                'system' => $systemPrompt,
                'tools' => $tools,
                'messages' => $messages,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Anthropic API request failed: '.$response->body());
        }

        $payload = $response->json();

        return [
            'content' => is_array($payload['content'] ?? null) ? $payload['content'] : [],
            'stop_reason' => is_string($payload['stop_reason'] ?? null) ? $payload['stop_reason'] : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $cfg
     * @param  list<array{role: string, content: mixed}>  $messages
     * @param  list<array<string, mixed>>  $tools
     * @return array{content: list<array<string, mixed>>, stop_reason?: string}
     */
    private function chatOpenAiCompatible(array $cfg, array $messages, array $tools, string $systemPrompt): array
    {
        $base = rtrim((string) ($cfg['base_url'] ?: 'https://api.openai.com/v1'), '/');
        $url = $cfg['provider'] === 'azure_openai'
            ? $base.'/chat/completions?api-version='.urlencode((string) $cfg['azure_api_version'])
            : $base.'/chat/completions';

        $headers = $cfg['provider'] === 'azure_openai'
            ? ['api-key' => (string) $cfg['api_key'], 'content-type' => 'application/json']
            : [
                'Authorization' => 'Bearer '.$cfg['api_key'],
                'content-type' => 'application/json',
            ];

        $openAiMessages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ...$this->toOpenAiMessages($messages),
        ];

        $payload = [
            'model' => (string) $cfg['model'],
            'max_tokens' => 2048,
            'messages' => $openAiMessages,
            'tools' => array_map(fn (array $tool): array => [
                'type' => 'function',
                'function' => [
                    'name' => $tool['name'],
                    'description' => $tool['description'] ?? '',
                    'parameters' => $tool['input_schema'] ?? ['type' => 'object', 'properties' => (object) []],
                ],
            ], $tools),
        ];

        $response = Http::timeout(60)->withHeaders($headers)->post($url, $payload);

        if (! $response->successful()) {
            throw new RuntimeException('OpenAI-compatible API request failed: '.$response->body());
        }

        $choice = $response->json('choices.0.message') ?? [];
        $contentBlocks = [];

        if (is_string($choice['content'] ?? null) && $choice['content'] !== '') {
            $contentBlocks[] = ['type' => 'text', 'text' => $choice['content']];
        }

        foreach ($choice['tool_calls'] ?? [] as $toolCall) {
            $fn = $toolCall['function'] ?? [];
            $args = json_decode((string) ($fn['arguments'] ?? '{}'), true);
            $contentBlocks[] = [
                'type' => 'tool_use',
                'id' => $toolCall['id'] ?? Str::uuid()->toString(),
                'name' => $fn['name'] ?? '',
                'input' => is_array($args) ? $args : [],
            ];
        }

        return [
            'content' => $contentBlocks,
            'stop_reason' => is_string($response->json('choices.0.finish_reason'))
                ? $response->json('choices.0.finish_reason')
                : null,
        ];
    }

    /**
     * @param  list<array{role: string, content: mixed}>  $messages
     * @return list<array<string, mixed>>
     */
    private function toOpenAiMessages(array $messages): array
    {
        $out = [];

        foreach ($messages as $message) {
            $role = $message['role'];
            $content = $message['content'];

            if (is_string($content)) {
                $out[] = ['role' => $role, 'content' => $content];

                continue;
            }

            if (! is_array($content)) {
                continue;
            }

            if ($role === 'assistant') {
                $textParts = [];
                $toolCalls = [];
                foreach ($content as $block) {
                    if (! is_array($block)) {
                        continue;
                    }
                    if (($block['type'] ?? '') === 'text') {
                        $textParts[] = (string) ($block['text'] ?? '');
                    }
                    if (($block['type'] ?? '') === 'tool_use') {
                        $toolCalls[] = [
                            'id' => $block['id'] ?? Str::uuid()->toString(),
                            'type' => 'function',
                            'function' => [
                                'name' => $block['name'] ?? '',
                                'arguments' => json_encode($block['input'] ?? []),
                            ],
                        ];
                    }
                }
                $row = ['role' => 'assistant', 'content' => trim(implode("\n", $textParts)) ?: null];
                if ($toolCalls !== []) {
                    $row['tool_calls'] = $toolCalls;
                }
                $out[] = $row;

                continue;
            }

            // tool results as user content blocks → OpenAI tool role messages
            foreach ($content as $block) {
                if (! is_array($block) || ($block['type'] ?? '') !== 'tool_result') {
                    continue;
                }
                $out[] = [
                    'role' => 'tool',
                    'tool_call_id' => $block['tool_use_id'] ?? Str::uuid()->toString(),
                    'content' => is_string($block['content'] ?? null)
                        ? $block['content']
                        : json_encode($block['content'] ?? []),
                ];
            }
        }

        return $out;
    }
}
