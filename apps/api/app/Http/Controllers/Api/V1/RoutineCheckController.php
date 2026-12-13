<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompleteRoutineCheckRequest;
use App\Http\Requests\SkipRoutineCheckRequest;
use App\Http\Resources\RoutineCheckResource;
use App\Models\RoutineCheck;
use App\Models\RoutineTemplate;
use App\Services\Routines\RoutineOccurrenceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RoutineCheckController extends Controller
{
    public function __construct(
        private readonly RoutineOccurrenceService $occurrenceService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', RoutineCheck::class);

        $user = $request->user();
        $date = Carbon::parse($request->query('date', today()->toDateString()))->startOfDay();
        $departmentScope = $request->query('scope') === 'department';

        if ($departmentScope) {
            $this->authorize('viewDepartment', RoutineCheck::class);
            $this->occurrenceService->ensureForDate($date);
        } else {
            $this->occurrenceService->ensureForDate($date, $user);
        }

        $query = RoutineCheck::query()
            ->with(['template', 'user'])
            ->whereDate('occurrence_on', $date->toDateString())
            ->orderBy('id');

        if ($departmentScope) {
            $query->whereHas('template', function ($builder) use ($user): void {
                if ($user->hasRole('hod') && ! $user->hasRole('admin')) {
                    $builder->where('department_id', $user->department_id);
                }
            });
        } else {
            $query->where('user_id', $user->id);
        }

        return RoutineCheckResource::collection($query->paginate(50));
    }

    public function history(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewHistory', RoutineCheck::class);

        $validated = $request->validate([
            'template_id' => ['required', 'integer', 'exists:routine_templates,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $template = RoutineTemplate::query()->findOrFail($validated['template_id']);
        $this->authorize('view', $template);

        $user = $request->user();

        $query = RoutineCheck::query()
            ->with(['template', 'user'])
            ->where('template_id', $template->id)
            ->orderByDesc('occurrence_on')
            ->orderByDesc('id');

        if ($validated['from'] ?? null) {
            $query->whereDate('occurrence_on', '>=', $validated['from']);
        }

        if ($validated['to'] ?? null) {
            $query->whereDate('occurrence_on', '<=', $validated['to']);
        }

        if ($validated['user_id'] ?? null) {
            $query->where('user_id', $validated['user_id']);
        } elseif (! $user->hasAnyRole(['admin', 'hod', 'executive', 'hr'])) {
            $query->where('user_id', $user->id);
        }

        return RoutineCheckResource::collection($query->paginate(25));
    }

    public function complete(CompleteRoutineCheckRequest $request, RoutineCheck $routineCheck): RoutineCheckResource
    {
        $this->authorize('complete', $routineCheck);

        $check = $this->occurrenceService->complete(
            $routineCheck,
            $request->user(),
            $request->validated('note'),
        );

        return new RoutineCheckResource($check->load(['template', 'user']));
    }

    public function skip(SkipRoutineCheckRequest $request, RoutineCheck $routineCheck): RoutineCheckResource
    {
        $this->authorize('skip', $routineCheck);

        $check = $this->occurrenceService->skip(
            $routineCheck,
            $request->user(),
            $request->validated('note'),
        );

        return new RoutineCheckResource($check->load(['template', 'user']));
    }
}