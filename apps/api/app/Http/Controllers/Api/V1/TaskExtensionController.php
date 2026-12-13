<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExtensionRequest;
use App\Http\Resources\ExtensionRequestResource;
use App\Models\Task;
use App\Services\Tasks\ExtensionRequestService;
use Illuminate\Support\Carbon;

class TaskExtensionController extends Controller
{
    public function __construct(private readonly ExtensionRequestService $extensionRequestService) {}

    public function store(StoreExtensionRequest $request, Task $task): ExtensionRequestResource
    {
        $this->authorize('requestExtension', $task);

        $extension = $this->extensionRequestService->request(
            $task,
            $request->user(),
            Carbon::parse($request->string('new_due_date')),
            $request->string('reason')->toString(),
        );

        return new ExtensionRequestResource($extension);
    }
}