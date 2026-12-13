<?php

namespace App\Policies;

use App\Models\ExtensionRequest;
use App\Models\User;
use App\Services\Workflow\WorkflowService;

class ExtensionRequestPolicy
{
    public function __construct(private readonly WorkflowService $workflowService) {}

    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hod', 'staff', 'executive', 'hr']);
    }

    public function view(User $user, ExtensionRequest $extensionRequest): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function approve(User $user, ExtensionRequest $extensionRequest): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->hasRole('staff')) {
            return false;
        }

        $extensionRequest->loadMissing('task');

        return $this->workflowService->isHodOfAssigneeDepartment($user, $extensionRequest->task);
    }

    public function reject(User $user, ExtensionRequest $extensionRequest): bool
    {
        return $this->approve($user, $extensionRequest);
    }
}