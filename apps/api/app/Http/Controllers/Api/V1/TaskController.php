<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskEventResource;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Services\Schedule\ScheduleService;
use App\Services\Tasks\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class TaskController extends Controller
{
    public function __construct(private readonly TaskService $taskService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Task::class);

        $user = $request->user();
        $query = Task::query()->with(['goal.period', 'programme', 'assignee'])->orderByDesc('id');

        if ($request->filled('goal_id')) {
            $query->where('goal_id', $request->integer('goal_id'));
        }

        if ($request->filled('programme_id')) {
            $query->where('programme_id', $request->integer('programme_id'));
        }

        if ($request->boolean('unassigned')) {
            $query->whereNull('assignee_id');
        }

        if ($request->filled('assignee_id')) {
            $query->where('assignee_id', $request->integer('assignee_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('bucket_id')) {
            $query->where('bucket_id', $request->integer('bucket_id'));
        }

        if ($user->hasRole('hod') && $user->department_id !== null && ! $user->hasAnyRole(['admin', 'executive', 'hr'])) {
            $query->where(function ($inner) use ($user): void {
                $inner->whereHas('assignee', fn ($q) => $q->where('department_id', $user->department_id))
                    ->orWhereHas('programme', fn ($q) => $q->where('department_id', $user->department_id))
                    ->orWhere(fn ($q) => $q->whereNull('assignee_id')->whereNull('programme_id')
                        ->whereHas('goal', fn ($goal) => $goal->where('department_id', $user->department_id)));
            });
        } elseif (! $user->hasAnyRole(['admin', 'executive', 'hr'])) {
            $query->where('assignee_id', $user->id);
        }

        $perPage = min(100, max(1, $request->integer('per_page', 50)));

        return TaskResource::collection($query->paginate($perPage));
    }

    public function store(StoreTaskRequest $request): JsonResponse
    {
        $this->authorize('create', Task::class);

        $task = $this->taskService->create($request->validated(), $request->user());

        return (new TaskResource($task))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Task $task): TaskResource
    {
        $this->authorize('view', $task);

        return new TaskResource($task);
    }

    public function update(UpdateTaskRequest $request, Task $task): TaskResource
    {
        $this->authorize('update', $task);

        $task = $this->taskService->update($task, $request->validated(), $request->user());

        return new TaskResource($task);
    }

    public function destroy(Task $task): Response
    {
        $this->authorize('delete', $task);

        DB::transaction(function () use ($task): void {
            $task->scheduleItems()->where('notes', ScheduleService::ASSIGNMENT_NOTE)
                ->where('status', 'planned')->delete();
            $task->delete();
        });

        return response()->noContent();
    }

    public function complete(Request $request, Task $task): TaskResource
    {
        $this->authorize('complete', $task);

        $result = $this->taskService->complete($task, $request->user());

        $task = $result['task'];
        $task->lateness = $result['lateness'];

        return new TaskResource($task);
    }

    public function events(Task $task): AnonymousResourceCollection
    {
        $this->authorize('view', $task);

        $events = $task->events()->orderByDesc('created_at')->orderByDesc('id')->paginate(50);

        return TaskEventResource::collection($events);
    }
}
