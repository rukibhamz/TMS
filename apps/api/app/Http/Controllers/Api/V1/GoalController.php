<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClearGoalProgressRequest;
use App\Http\Requests\StoreGoalRequest;
use App\Http\Requests\UpdateGoalProgressRequest;
use App\Http\Requests\UpdateGoalRequest;
use App\Http\Resources\GoalResource;
use App\Models\Goal;
use App\Services\Goals\GoalProgressService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class GoalController extends Controller
{
    public function __construct(private readonly GoalProgressService $goalProgressService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Goal::class);

        $user = $request->user();
        $query = Goal::query()->with('period')->orderByDesc('id');

        if ($request->filled('period_id')) {
            $query->where('period_id', $request->integer('period_id'));
        }

        if ($request->filled('level')) {
            $query->where('level', $request->string('level'));
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }

        if ($user->hasRole('hod') && $user->department_id !== null && ! $user->hasAnyRole(['admin', 'executive', 'hr'])) {
            $query->where(function ($inner) use ($user): void {
                $inner->where('department_id', $user->department_id)
                    ->orWhere(fn ($q) => $q->whereNull('department_id')->where('level', Goal::LEVEL_ORGANIZATION));
            });
        } elseif (! $user->hasAnyRole(['admin', 'executive', 'hr'])) {
            $query->where('owner_user_id', $user->id);
        }

        $goals = $query->paginate(25);

        $goals->getCollection()->transform(function (Goal $goal): Goal {
            $goal->progress = $this->goalProgressService->progressFor($goal);

            return $goal;
        });

        return GoalResource::collection($goals);
    }

    public function store(StoreGoalRequest $request): GoalResource
    {
        $this->authorize('create', Goal::class);

        $goal = Goal::query()->create($request->validated());
        $goal->progress = $this->goalProgressService->progressFor($goal);

        return new GoalResource($goal);
    }

    public function show(Goal $goal): GoalResource
    {
        $this->authorize('view', $goal);

        $goal->progress = $this->goalProgressService->progressFor($goal);

        return new GoalResource($goal);
    }

    public function update(UpdateGoalRequest $request, Goal $goal): GoalResource
    {
        $this->authorize('update', $goal);

        $goal->fill($request->validated());
        $goal->save();

        $this->goalProgressService->recomputeAncestors($goal);

        $goal->progress = $this->goalProgressService->progressFor($goal);

        return new GoalResource($goal);
    }

    public function destroy(Goal $goal): Response
    {
        $this->authorize('delete', $goal);

        $goal->delete();

        return response()->noContent();
    }

    public function showProgress(Goal $goal): GoalResource
    {
        $this->authorize('view', $goal);

        $goal->progress = $this->goalProgressService->progressFor($goal);

        return new GoalResource($goal);
    }

    public function updateProgressOverride(UpdateGoalProgressRequest $request, Goal $goal): GoalResource
    {
        $this->authorize('manageProgressOverride', $goal);

        $goal = $this->goalProgressService->setOverride(
            $goal,
            $request->user(),
            (string) $request->input('progress'),
            $request->string('reason')->toString(),
        );

        $goal->progress = $this->goalProgressService->progressFor($goal);

        return new GoalResource($goal);
    }

    public function clearProgressOverride(ClearGoalProgressRequest $request, Goal $goal): GoalResource
    {
        $this->authorize('manageProgressOverride', $goal);

        $goal = $this->goalProgressService->clearOverride($goal, $request->user());
        $goal->progress = $this->goalProgressService->progressFor($goal);

        return new GoalResource($goal);
    }
}
