<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ActFinanceRequestRequest;
use App\Http\Requests\StoreFinanceRequestRequest;
use App\Http\Requests\UpdateFinanceRequestRequest;
use App\Http\Resources\FinanceRequestResource;
use App\Models\FinanceRequest;
use App\Services\Finance\FinanceRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FinanceRequestController extends Controller
{
    public function __construct(
        private readonly FinanceRequestService $financeRequestService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', FinanceRequest::class);

        $user = $request->user();
        $query = FinanceRequest::query()
            ->with(['requester', 'department', 'workflowInstance.steps', 'evidence'])
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($user->hasRole('finance') || $user->hasRole('admin')) {
            // full list
        } elseif ($user->hasRole('hod')) {
            $query->where('department_id', $user->department_id);
        } else {
            $query->where('requester_id', $user->id);
        }

        return FinanceRequestResource::collection($query->paginate(25));
    }

    public function store(StoreFinanceRequestRequest $request): JsonResponse
    {
        $this->authorize('create', FinanceRequest::class);

        $financeRequest = $this->financeRequestService->createDraft(
            $request->user(),
            $request->validated(),
        );

        if ($request->boolean('submit')) {
            $this->authorize('submit', $financeRequest);
            $financeRequest = $this->financeRequestService->submit($financeRequest, $request->user());
        }

        return (new FinanceRequestResource(
            $financeRequest->load(['requester', 'department', 'workflowInstance.steps', 'evidence']),
        ))->response()->setStatusCode(201);
    }

    public function show(FinanceRequest $financeRequest): FinanceRequestResource
    {
        $this->authorize('view', $financeRequest);

        $financeRequest->load(['requester', 'department', 'workflowInstance.steps', 'evidence']);

        return new FinanceRequestResource($financeRequest);
    }

    public function update(
        UpdateFinanceRequestRequest $request,
        FinanceRequest $financeRequest,
    ): FinanceRequestResource {
        $this->authorize('update', $financeRequest);

        $financeRequest->fill($request->validated());
        $financeRequest->save();

        return new FinanceRequestResource(
            $financeRequest->fresh(['requester', 'department', 'workflowInstance.steps', 'evidence']),
        );
    }

    public function submit(FinanceRequest $financeRequest): FinanceRequestResource
    {
        $this->authorize('submit', $financeRequest);

        $updated = $this->financeRequestService->submit($financeRequest, request()->user());

        return new FinanceRequestResource($updated);
    }

    public function act(
        ActFinanceRequestRequest $request,
        FinanceRequest $financeRequest,
    ): FinanceRequestResource {
        $this->authorize('act', $financeRequest);

        $updated = $this->financeRequestService->act(
            $financeRequest,
            $request->user(),
            $request->string('action')->toString(),
            $request->input('comment'),
        );

        return new FinanceRequestResource($updated);
    }
}
