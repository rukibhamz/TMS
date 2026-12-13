<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateLlmSettingsRequest;
use App\Http\Requests\UpdateMicrosoftSsoSettingsRequest;
use App\Http\Requests\UpdateRagSettingsRequest;
use App\Models\SystemSetting;
use App\Services\AuditLogger;
use App\Services\Settings\SystemSettingsService;
use Illuminate\Http\JsonResponse;

class IntegrationSettingsController extends Controller
{
    public function __construct(
        private readonly SystemSettingsService $settings,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function showMicrosoft(): JsonResponse
    {
        $this->authorize('viewAny', SystemSetting::class);

        $stored = $this->settings->getGroup(SystemSetting::GROUP_MICROSOFT_SSO, true);
        $runtime = $this->settings->microsoftConfig();

        return response()->json([
            'data' => [
                'enabled' => $stored['enabled'] ?? $runtime['enabled'],
                'client_id' => $stored['client_id'] ?? $runtime['client_id'],
                'client_secret' => $stored['client_secret'] ?? null,
                'client_secret_configured' => (bool) ($stored['client_secret_configured'] ?? filled($runtime['client_secret'])),
                'tenant_id' => $stored['tenant_id'] ?? $runtime['tenant'],
                'redirect_uri' => $stored['redirect_uri'] ?? $runtime['redirect'],
                'ready' => $runtime['enabled'],
            ],
        ]);
    }

    public function updateMicrosoft(UpdateMicrosoftSsoSettingsRequest $request): JsonResponse
    {
        $this->authorize('update', SystemSetting::class);

        $this->settings->putGroup(
            SystemSetting::GROUP_MICROSOFT_SSO,
            $request->validated(),
            ['client_secret'],
        );

        $this->settings->applyMicrosoftRuntimeConfig();

        $this->auditLogger->record(
            $request->user(),
            'settings_updated',
            'system_settings',
            null,
            ['group' => SystemSetting::GROUP_MICROSOFT_SSO],
        );

        return $this->showMicrosoft();
    }

    public function showLlm(): JsonResponse
    {
        $this->authorize('viewAny', SystemSetting::class);

        $stored = $this->settings->getGroup(SystemSetting::GROUP_LLM, true);
        $runtime = $this->settings->llmConfig();

        return response()->json([
            'data' => [
                'provider' => $stored['provider'] ?? $runtime['provider'],
                'api_key' => $stored['api_key'] ?? null,
                'api_key_configured' => (bool) ($stored['api_key_configured'] ?? filled($runtime['api_key'])),
                'base_url' => $stored['base_url'] ?? $runtime['base_url'],
                'model' => $stored['model'] ?? $runtime['model'],
                'embedding_model' => $stored['embedding_model'] ?? $runtime['embedding_model'],
                'azure_api_version' => $stored['azure_api_version'] ?? $runtime['azure_api_version'],
                'ready' => filled($runtime['api_key']) && $runtime['provider'] !== 'none',
            ],
        ]);
    }

    public function updateLlm(UpdateLlmSettingsRequest $request): JsonResponse
    {
        $this->authorize('update', SystemSetting::class);

        $this->settings->putGroup(
            SystemSetting::GROUP_LLM,
            $request->validated(),
            ['api_key'],
        );

        $this->auditLogger->record(
            $request->user(),
            'settings_updated',
            'system_settings',
            null,
            ['group' => SystemSetting::GROUP_LLM, 'provider' => $request->validated('provider')],
        );

        return $this->showLlm();
    }

    public function showRag(): JsonResponse
    {
        $this->authorize('viewAny', SystemSetting::class);

        return response()->json([
            'data' => $this->settings->ragConfig(),
        ]);
    }

    public function updateRag(UpdateRagSettingsRequest $request): JsonResponse
    {
        $this->authorize('update', SystemSetting::class);

        $this->settings->putGroup(
            SystemSetting::GROUP_RAG,
            $request->validated(),
            [],
        );

        $this->auditLogger->record(
            $request->user(),
            'settings_updated',
            'system_settings',
            null,
            ['group' => SystemSetting::GROUP_RAG],
        );

        return $this->showRag();
    }
}
