<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskBucketRequest;
use App\Http\Requests\UpdateTaskBucketRequest;
use App\Http\Resources\TaskBucketResource;
use App\Models\TaskBucket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class TaskBucketController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', TaskBucket::class);

        $user = $request->user();
        $query = TaskBucket::query()->orderBy('sort_order')->orderBy('name');

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }
        if (! $user->hasAnyRole(['admin', 'executive', 'hr'])) {
            $query->where('department_id', $user->department_id);
        }

        return TaskBucketResource::collection($query->paginate(50));
    }

    public function store(StoreTaskBucketRequest $request): JsonResponse
    {
        $this->authorize('create', TaskBucket::class);

        $data = $request->validated();
        $user = $request->user();

        if ($user->hasRole('hod') && ! $user->hasRole('admin')) {
            abort_if($user->department_id === null, 403);
            $data['department_id'] = $user->department_id;
        }

        $bucket = TaskBucket::query()->create($data);

        return (new TaskBucketResource($bucket))
            ->response()
            ->setStatusCode(201);
    }

    public function show(TaskBucket $taskBucket): TaskBucketResource
    {
        $this->authorize('view', $taskBucket);

        return new TaskBucketResource($taskBucket);
    }

    public function update(UpdateTaskBucketRequest $request, TaskBucket $taskBucket): TaskBucketResource
    {
        $this->authorize('update', $taskBucket);

        $taskBucket->fill($request->validated());
        $taskBucket->save();

        return new TaskBucketResource($taskBucket);
    }

    public function destroy(TaskBucket $taskBucket): Response
    {
        $this->authorize('delete', $taskBucket);
        $taskBucket->delete();

        return response()->noContent();
    }
}
