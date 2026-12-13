<?php

namespace App\Services\Settings;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\DB;

class SystemSettingsService
{
    public const SECRET_PLACEHOLDER = '••••••••';

    /**
     * @return array<string, mixed>
     */
    public function getGroup(string $group, bool $maskSecrets = true): array
    {
        $rows = SystemSetting::query()
            ->where('group', $group)
            ->get();

        $out = [];
        foreach ($rows as $row) {
            $value = $row->value;
            if ($maskSecrets && $row->is_secret) {
                $out[$row->key] = filled($value) ? self::SECRET_PLACEHOLDER : null;
                $out[$row->key.'_configured'] = filled($value);
            } else {
                $out[$row->key] = $this->decodeValue($value);
            }
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  list<string>  $secretKeys
     */
    public function putGroup(string $group, array $values, array $secretKeys = []): void
    {
        DB::transaction(function () use ($group, $values, $secretKeys): void {
            foreach ($values as $key => $value) {
                if (! is_string($key) || $key === '' || str_ends_with($key, '_configured')) {
                    continue;
                }

                $isSecret = in_array($key, $secretKeys, true);

                if ($isSecret && (string) $value === self::SECRET_PLACEHOLDER) {
                    continue;
                }

                if ($isSecret && ($value === null || $value === '')) {
                    SystemSetting::query()
                        ->where('group', $group)
                        ->where('key', $key)
                        ->delete();

                    continue;
                }

                $stored = is_bool($value) || is_int($value) || is_float($value) || is_array($value)
                    ? json_encode($value)
                    : (string) $value;

                SystemSetting::query()->updateOrCreate(
                    ['group' => $group, 'key' => $key],
                    [
                        'value' => $stored,
                        'is_secret' => $isSecret,
                    ],
                );
            }
        });
    }

    public function getPlain(string $group, string $key, mixed $default = null): mixed
    {
        $row = SystemSetting::query()
            ->where('group', $group)
            ->where('key', $key)
            ->first();

        if ($row === null) {
            return $default;
        }

        return $this->decodeValue($row->value) ?? $default;
    }

    /**
     * Merge DB microsoft_sso settings over env-backed config.
     *
     * @return array{client_id: ?string, client_secret: ?string, redirect: ?string, tenant: ?string, enabled: bool}
     */
    public function microsoftConfig(): array
    {
        $fromDb = $this->getGroup(SystemSetting::GROUP_MICROSOFT_SSO, false);

        $clientId = $fromDb['client_id'] ?? config('services.microsoft.client_id');
        $clientSecret = $fromDb['client_secret'] ?? config('services.microsoft.client_secret');
        $redirect = $fromDb['redirect_uri'] ?? config('services.microsoft.redirect');
        $tenant = $fromDb['tenant_id'] ?? config('services.microsoft.tenant');
        $enabled = array_key_exists('enabled', $fromDb)
            ? filter_var($fromDb['enabled'], FILTER_VALIDATE_BOOLEAN)
            : filled($clientId);

        return [
            'client_id' => is_string($clientId) ? $clientId : null,
            'client_secret' => is_string($clientSecret) ? $clientSecret : null,
            'redirect' => is_string($redirect) ? $redirect : null,
            'tenant' => is_string($tenant) ? $tenant : 'common',
            'enabled' => $enabled && filled($clientId) && filled($clientSecret),
        ];
    }

    /**
     * @return array{
     *   provider: string,
     *   api_key: ?string,
     *   base_url: ?string,
     *   model: ?string,
     *   embedding_model: ?string,
     *   azure_api_version: ?string
     * }
     */
    public function llmConfig(): array
    {
        $fromDb = $this->getGroup(SystemSetting::GROUP_LLM, false);

        $provider = (string) ($fromDb['provider'] ?? (
            filled(config('services.anthropic.api_key')) ? 'anthropic' : 'none'
        ));

        $apiKey = $fromDb['api_key'] ?? match ($provider) {
            'anthropic' => config('services.anthropic.api_key'),
            default => null,
        };

        $baseUrl = $fromDb['base_url'] ?? match ($provider) {
            'anthropic' => config('services.anthropic.base_url'),
            'openai' => 'https://api.openai.com/v1',
            default => null,
        };

        $model = $fromDb['model'] ?? match ($provider) {
            'anthropic' => config('services.anthropic.model'),
            'openai', 'openai_compatible', 'azure_openai' => 'gpt-4o-mini',
            default => null,
        };

        return [
            'provider' => $provider,
            'api_key' => is_string($apiKey) ? $apiKey : null,
            'base_url' => is_string($baseUrl) ? $baseUrl : null,
            'model' => is_string($model) ? $model : null,
            'embedding_model' => is_string($fromDb['embedding_model'] ?? null)
                ? $fromDb['embedding_model']
                : 'text-embedding-3-small',
            'azure_api_version' => is_string($fromDb['azure_api_version'] ?? null)
                ? $fromDb['azure_api_version']
                : '2024-08-01-preview',
        ];
    }

    /**
     * @return array{enabled: bool, top_k: int, auto_inject: bool}
     */
    public function ragConfig(): array
    {
        $fromDb = $this->getGroup(SystemSetting::GROUP_RAG, false);

        return [
            'enabled' => array_key_exists('enabled', $fromDb)
                ? filter_var($fromDb['enabled'], FILTER_VALIDATE_BOOLEAN)
                : true,
            'top_k' => max(1, min(10, (int) ($fromDb['top_k'] ?? 5))),
            'auto_inject' => array_key_exists('auto_inject', $fromDb)
                ? filter_var($fromDb['auto_inject'], FILTER_VALIDATE_BOOLEAN)
                : true,
        ];
    }

    public function applyMicrosoftRuntimeConfig(): void
    {
        $cfg = $this->microsoftConfig();

        config([
            'services.microsoft.client_id' => $cfg['client_id'],
            'services.microsoft.client_secret' => $cfg['client_secret'],
            'services.microsoft.redirect' => $cfg['redirect'],
            'services.microsoft.tenant' => $cfg['tenant'],
        ]);
    }

    private function decodeValue(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        $trimmed = trim($value);
        if ($trimmed === 'true' || $trimmed === 'false') {
            return filter_var($trimmed, FILTER_VALIDATE_BOOLEAN);
        }

        if (
            (str_starts_with($trimmed, '{') && str_ends_with($trimmed, '}'))
            || (str_starts_with($trimmed, '[') && str_ends_with($trimmed, ']'))
        ) {
            $decoded = json_decode($trimmed, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }

        if (is_numeric($trimmed) && ! preg_match('/^0\d+/', $trimmed)) {
            return str_contains($trimmed, '.') ? (float) $trimmed : (int) $trimmed;
        }

        return $value;
    }
}
