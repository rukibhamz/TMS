<?php

use App\Http\Controllers\Api\V1\ActivityReportController;
use App\Http\Controllers\Api\V1\ChatController;
use App\Http\Controllers\Api\V1\ChartController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\SavedChartController;
use App\Http\Controllers\Api\V1\AppraisalController;
use App\Http\Controllers\Api\V1\AppraisalCycleController;
use App\Http\Controllers\Api\V1\KpiController;
use App\Http\Controllers\Api\V1\ScorecardDefinitionController;
use App\Http\Controllers\Api\V1\ScorecardEntryController;
use App\Http\Controllers\Api\V1\ApprovalController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\DepartmentController;
use App\Http\Controllers\Api\V1\EvidenceController;
use App\Http\Controllers\Api\V1\FinanceRequestController;
use App\Http\Controllers\Api\V1\GoalController;
use App\Http\Controllers\Api\V1\ImportController;
use App\Http\Controllers\Api\V1\IntegrationSettingsController;
use App\Http\Controllers\Api\V1\KnowledgeDocumentController;
use App\Http\Controllers\Api\V1\LookupListController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\ProgrammeController;
use App\Http\Controllers\Api\V1\ProgrammeTemplateController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\OutputTargetController;
use App\Http\Controllers\Api\V1\PeriodController;
use App\Http\Controllers\Api\V1\CommitmentController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\RiskController;
use App\Http\Controllers\Api\V1\RoutineCheckController;
use App\Http\Controllers\Api\V1\RoutineTemplateController;
use App\Http\Controllers\Api\V1\ScheduleItemController;
use App\Http\Controllers\Api\V1\ScheduleTemplateController;
use App\Http\Controllers\Api\V1\TaskBucketController;
use App\Http\Controllers\Api\V1\TaskController;
use App\Http\Controllers\Api\V1\TaskExtensionController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('auth:sanctum')->group(function (): void {
    Route::get('me', [MeController::class, 'show']);

    Route::apiResource('users', UserController::class)->only(['index', 'show', 'update']);
    Route::apiResource('departments', DepartmentController::class);
    Route::apiResource('periods', PeriodController::class);

    Route::get('audit-logs', [AuditLogController::class, 'index']);

    Route::get('integrations/microsoft', [IntegrationSettingsController::class, 'showMicrosoft']);
    Route::put('integrations/microsoft', [IntegrationSettingsController::class, 'updateMicrosoft']);
    Route::get('integrations/llm', [IntegrationSettingsController::class, 'showLlm']);
    Route::put('integrations/llm', [IntegrationSettingsController::class, 'updateLlm']);
    Route::get('integrations/rag', [IntegrationSettingsController::class, 'showRag']);
    Route::put('integrations/rag', [IntegrationSettingsController::class, 'updateRag']);

    Route::get('knowledge-documents/search', [KnowledgeDocumentController::class, 'search']);
    Route::post('knowledge-documents/{knowledge_document}/reindex', [KnowledgeDocumentController::class, 'reindex']);
    Route::apiResource('knowledge-documents', KnowledgeDocumentController::class);

    Route::apiResource('routine-templates', RoutineTemplateController::class);

    Route::get('lookup-lists', [LookupListController::class, 'index']);
    Route::put('lookup-lists', [LookupListController::class, 'updateOrCreate']);

    Route::apiResource('programme-templates', ProgrammeTemplateController::class);

    Route::post('programmes/{programme}/generate-tasks', [ProgrammeController::class, 'generateTasks']);
    Route::get('programmes/{programme}/readiness', [ProgrammeController::class, 'readiness']);
    Route::apiResource('programmes', ProgrammeController::class);

    Route::apiResource('risks', RiskController::class);
    Route::apiResource('commitments', CommitmentController::class);
    Route::apiResource('reviews', ReviewController::class);

    Route::post('imports', [ImportController::class, 'store']);
    Route::post('imports/{import_job}/preview', [ImportController::class, 'preview']);
    Route::post('imports/{import_job}/commit', [ImportController::class, 'commit']);

    Route::get('routine-checks/history', [RoutineCheckController::class, 'history']);
    Route::get('routine-checks', [RoutineCheckController::class, 'index']);
    Route::post('routine-checks/{routine_check}/complete', [RoutineCheckController::class, 'complete']);
    Route::post('routine-checks/{routine_check}/skip', [RoutineCheckController::class, 'skip']);

    Route::get('goals/{goal}/progress', [GoalController::class, 'showProgress']);
    Route::patch('goals/{goal}/progress-override', [GoalController::class, 'updateProgressOverride']);
    Route::delete('goals/{goal}/progress-override', [GoalController::class, 'clearProgressOverride']);
    Route::apiResource('goals', GoalController::class);

    Route::post('tasks/{task}/complete', [TaskController::class, 'complete']);
    Route::get('tasks/{task}/events', [TaskController::class, 'events']);
    Route::post('tasks/{task}/extensions', [TaskExtensionController::class, 'store']);
    Route::apiResource('task-buckets', TaskBucketController::class);
    Route::apiResource('tasks', TaskController::class);

    Route::get('evidence', [EvidenceController::class, 'index']);
    Route::post('evidence', [EvidenceController::class, 'store']);
    Route::get('evidence/{evidence}', [EvidenceController::class, 'show']);
    Route::get('evidence/{evidence}/download-url', [EvidenceController::class, 'downloadUrl']);
    Route::post('evidence/{evidence}/verify', [EvidenceController::class, 'verify']);
    Route::post('evidence/{evidence}/return', [EvidenceController::class, 'returnEvidence']);

    Route::get('approvals', [ApprovalController::class, 'index']);
    Route::post('approvals/{extension_request}/act', [ApprovalController::class, 'act']);

    Route::get('finance-requests', [FinanceRequestController::class, 'index']);
    Route::post('finance-requests', [FinanceRequestController::class, 'store']);
    Route::get('finance-requests/{finance_request}', [FinanceRequestController::class, 'show']);
    Route::patch('finance-requests/{finance_request}', [FinanceRequestController::class, 'update']);
    Route::post('finance-requests/{finance_request}/submit', [FinanceRequestController::class, 'submit']);
    Route::post('finance-requests/{finance_request}/act', [FinanceRequestController::class, 'act']);

    Route::post('schedule-items/generate-week', [ScheduleItemController::class, 'generateWeek']);
    Route::apiResource('schedule-items', ScheduleItemController::class);

    Route::apiResource('schedule-templates', ScheduleTemplateController::class);
    Route::apiResource('output-targets', OutputTargetController::class);

    Route::get('notifications', [NotificationController::class, 'index']);
    Route::patch('notifications/{notification}/read', [NotificationController::class, 'read']);
    Route::post('notifications/read-all', [NotificationController::class, 'readAll']);

    Route::get('reports/activity', [ActivityReportController::class, 'preview']);
    Route::get('reports/activity.csv', [ActivityReportController::class, 'exportCsv']);
    Route::get('reports/activity/saved', [ActivityReportController::class, 'index']);
    Route::get('reports/activity/saved/{activity_report}', [ActivityReportController::class, 'show']);
    Route::delete('reports/activity/saved/{activity_report}', [ActivityReportController::class, 'destroy']);

    Route::apiResource('scorecard-definitions', ScorecardDefinitionController::class)->only(['index', 'store', 'show', 'update']);
    Route::apiResource('scorecard-entries', ScorecardEntryController::class)->only(['index', 'store', 'show', 'update']);

    Route::post('appraisal-cycles/{appraisal_cycle}/open', [AppraisalCycleController::class, 'open']);
    Route::apiResource('appraisal-cycles', AppraisalCycleController::class);

    Route::get('appraisals', [AppraisalController::class, 'index']);
    Route::get('appraisals/{appraisal}', [AppraisalController::class, 'show']);
    Route::patch('appraisals/{appraisal}', [AppraisalController::class, 'update']);
    Route::post('appraisals/{appraisal}/submit', [AppraisalController::class, 'submit']);
    Route::post('appraisals/{appraisal}/acknowledge', [AppraisalController::class, 'acknowledge']);
    Route::post('appraisals/{appraisal}/dispute', [AppraisalController::class, 'dispute']);
    Route::post('appraisals/{appraisal}/finalize', [AppraisalController::class, 'finalize']);

    Route::get('kpi/users/{user}', [KpiController::class, 'showUser']);
    Route::get('kpi/departments/{department}', [KpiController::class, 'showDepartment']);
    Route::get('kpi/organization', [KpiController::class, 'showOrganization']);
    Route::post('kpi/snapshots/run', [KpiController::class, 'runSnapshots']);

    Route::post('chat', [ChatController::class, 'store']);
    Route::get('chat/conversations', [ChatController::class, 'index']);
    Route::get('chat/conversations/{conversation}', [ChatController::class, 'show']);

    Route::get('dashboards/{dashboard}/data', [DashboardController::class, 'data']);
    Route::apiResource('dashboards', DashboardController::class);

    Route::post('charts/query', [ChartController::class, 'query']);
    Route::match(['get', 'post'], 'charts/export.csv', [ChartController::class, 'exportCsv']);
    Route::apiResource('charts', SavedChartController::class)->parameters(['charts' => 'saved_chart']);
});