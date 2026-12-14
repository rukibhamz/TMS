<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ActApprovalRequest;
use App\Http\Resources\ExtensionRequestResource;
use App\Http\Resources\WorkflowApprovalResource;
use App\Models\ExtensionRequest;
use App\Services\Tasks\ExtensionRequestService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ApprovalController extends Controller
{
    public function __construct(
        private readonly ExtensionRequestService $extensionRequestService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', ExtensionRequest::class);
        $user = $request->user();

        $query = ExtensionRequest::query()
            ->with(['task.assignee', 'workflowInstance.steps'])
            ->whereHas('task')
            ->where('status', ExtensionRequest::STATUS_PENDING);

        if (! $user->hasRole('admin')) {
            $query->whereHas('task.assignee', function ($q) use ($user): void {
                $q->where('department_id', $user->department_id);
            });
        }

        $items = $query->orderByDesc('id')->paginate(25);

        return WorkflowApprovalResource::collection($items);
    }

    public function act(ActApprovalRequest $request, ExtensionRequest $extensionRequest): ExtensionRequestResource
    {
        $action = $request->string('action')->toString();
        $comment = $request->input('comment');

        if ($action === 'approve') {
            $this->authorize('approve', $extensionRequest);
            $extension = $this->extensionRequestService->approve($extensionRequest, $request->user(), $comment);
        } else {
            $this->authorize('reject', $extensionRequest);
            $extension = $this->extensionRequestService->reject($extensionRequest, $request->user(), $comment);
        }

        return new ExtensionRequestResource($extension);
    }
}
