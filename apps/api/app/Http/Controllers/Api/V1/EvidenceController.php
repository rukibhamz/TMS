<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReturnEvidenceRequest;
use App\Http\Requests\StoreEvidenceRequest;
use App\Http\Requests\VerifyEvidenceRequest;
use App\Http\Resources\EvidenceResource;
use App\Models\Evidence;
use App\Models\FinanceRequest;
use App\Models\Goal;
use App\Models\ScheduleItem;
use App\Models\Task;
use App\Policies\EvidencePolicy;
use App\Services\Evidence\EvidenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EvidenceController extends Controller
{
    public function __construct(
        private readonly EvidenceService $evidenceService,
        private readonly EvidencePolicy $evidencePolicy,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Evidence::class);

        $user = $request->user();
        $query = Evidence::query()->with('attachable')->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('attachable_type') && $request->filled('attachable_id')) {
            $type = EvidenceService::ATTACHABLE_TYPES[(string) $request->string('attachable_type')] ?? null;
            if ($type !== null) {
                $query->where('attachable_type', $type)
                    ->where('attachable_id', $request->integer('attachable_id'));
            }
        }

        if (! $user->hasRole('admin')) {
            $query->where(function ($inner) use ($user): void {
                $inner->where('uploaded_by', $user->id);

                $departmentId = $user->department_id;

                if ($user->hasRole('finance')) {
                    $inner->orWhere('attachable_type', FinanceRequest::class);
                }

                if ($user->hasRole('hod') && $departmentId !== null) {
                    $inner->orWhere(function ($hodQuery) use ($departmentId): void {
                        $hodQuery->where('attachable_type', Task::class)
                            ->whereIn('attachable_id', Task::query()
                                ->whereHas('assignee', fn ($q) => $q->where('department_id', $departmentId))
                                ->pluck('id'));
                        $hodQuery->orWhere(function ($goalQuery) use ($departmentId): void {
                            $goalQuery->where('attachable_type', Goal::class)
                                ->whereIn('attachable_id', Goal::query()
                                    ->where('department_id', $departmentId)
                                    ->pluck('id'));
                        });
                        $hodQuery->orWhere(function ($scheduleQuery) use ($departmentId): void {
                            $scheduleQuery->where('attachable_type', ScheduleItem::class)
                                ->whereIn('attachable_id', ScheduleItem::query()
                                    ->whereHas('user', fn ($q) => $q->where('department_id', $departmentId))
                                    ->pluck('id'));
                        });
                        $hodQuery->orWhere(function ($financeQuery) use ($departmentId): void {
                            $financeQuery->where('attachable_type', FinanceRequest::class)
                                ->whereIn('attachable_id', FinanceRequest::query()
                                    ->where('department_id', $departmentId)
                                    ->pluck('id'));
                        });
                    });
                } else {
                    $inner->orWhere(function ($staffQuery) use ($user): void {
                        $staffQuery->where('attachable_type', Task::class)
                            ->whereIn('attachable_id', Task::query()
                                ->where('assignee_id', $user->id)
                                ->pluck('id'));
                        $staffQuery->orWhere(function ($goalQuery) use ($user): void {
                            $goalQuery->where('attachable_type', Goal::class)
                                ->whereIn('attachable_id', Goal::query()
                                    ->where('owner_user_id', $user->id)
                                    ->pluck('id'));
                        });
                        $staffQuery->orWhere(function ($scheduleQuery) use ($user): void {
                            $scheduleQuery->where('attachable_type', ScheduleItem::class)
                                ->whereIn('attachable_id', ScheduleItem::query()
                                    ->where('user_id', $user->id)
                                    ->pluck('id'));
                        });
                        $staffQuery->orWhere(function ($financeQuery) use ($user): void {
                            $financeQuery->where('attachable_type', FinanceRequest::class)
                                ->whereIn('attachable_id', FinanceRequest::query()
                                    ->where('requester_id', $user->id)
                                    ->pluck('id'));
                        });
                    });
                }
            });
        }

        return EvidenceResource::collection($query->paginate(25));
    }

    public function store(StoreEvidenceRequest $request): EvidenceResource
    {
        $this->authorize('create', Evidence::class);

        $attachable = $this->evidenceService->resolveAttachable(
            $request->string('attachable_type')->toString(),
            $request->integer('attachable_id'),
        );

        abort_unless(
            $this->evidencePolicy->upload($request->user(), $attachable),
            403,
        );

        $evidence = $this->evidenceService->create(
            $request->file('file'),
            $request->user(),
            $attachable,
            $request->input('note'),
        );

        return new EvidenceResource($evidence);
    }

    public function show(Evidence $evidence): EvidenceResource
    {
        $this->authorize('view', $evidence);

        return new EvidenceResource($evidence);
    }

    public function downloadUrl(Evidence $evidence, Request $request): JsonResponse
    {
        $this->authorize('download', $evidence);

        $inline = $request->boolean('inline');

        $url = $this->evidenceService->temporaryDownloadUrl(
            $evidence,
            $request->user(),
            15,
            $inline,
        );

        return response()->json([
            'url' => $url,
            'inline' => $inline,
            'mime_type' => $evidence->mime_type,
            'file_name' => $evidence->file_name,
        ]);
    }

    public function verify(VerifyEvidenceRequest $request, Evidence $evidence): EvidenceResource
    {
        $this->authorize('verify', $evidence);

        $updated = $this->evidenceService->verify($evidence, $request->user());

        return new EvidenceResource($updated);
    }

    public function returnEvidence(ReturnEvidenceRequest $request, Evidence $evidence): EvidenceResource
    {
        $this->authorize('returnEvidence', $evidence);

        $updated = $this->evidenceService->return(
            $evidence,
            $request->user(),
            $request->string('return_reason')->toString(),
        );

        return new EvidenceResource($updated);
    }
}