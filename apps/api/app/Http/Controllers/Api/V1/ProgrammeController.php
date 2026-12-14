<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProgrammeRequest;
use App\Http\Requests\UpdateProgrammeRequest;
use App\Http\Resources\ProgrammeResource;
use App\Models\Programme;
use App\Services\Programmes\ProgrammeService;
use App\Services\Programmes\ReadinessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProgrammeController extends Controller
{
    public function __construct(
        private readonly ProgrammeService $programmeService,
        private readonly ReadinessService $readinessService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Programme::class);

        $user = $request->user();
        $query = Programme::query()->orderByDesc('id');

        if ($user->hasRole('hod') && ! $user->hasRole('admin')) {
            $query->where('department_id', $user->department_id);
        } elseif (! $user->hasAnyRole(['admin', 'executive', 'hr'])) {
            $query->where('department_id', $user->department_id);
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return ProgrammeResource::collection($query->paginate(25));
    }

    public function store(StoreProgrammeRequest $request): ProgrammeResource
    {
        $this->authorize('create', Programme::class);
        if (! $request->user()->hasRole('admin')) {
            abort_unless($request->integer('department_id') === $request->user()->department_id, 403);
        }

        $programme = DB::transaction(function () use ($request): Programme {
            $programme = $this->programmeService->create($request->validated());
            if ($programme->template_id && $programme->hasDateSet()) {
                $this->programmeService->generateTasks($programme, $request->user());
            }

            return $programme;
        });

        return new ProgrammeResource($programme);
    }

    public function show(Programme $programme): ProgrammeResource
    {
        $this->authorize('view', $programme);

        return new ProgrammeResource($programme);
    }

    public function update(UpdateProgrammeRequest $request, Programme $programme): ProgrammeResource
    {
        $this->authorize('update', $programme);

        $programme = $this->programmeService->update($programme, $request->validated(), $request->user());

        return new ProgrammeResource($programme);
    }

    public function destroy(Programme $programme): Response
    {
        $this->authorize('delete', $programme);

        $programme->delete();

        return response()->noContent();
    }

    public function generateTasks(Request $request, Programme $programme): JsonResponse
    {
        $this->authorize('update', $programme);

        try {
            $created = $this->programmeService->generateTasks($programme, $request->user());
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['programme' => $exception->getMessage()]);
        }

        return response()->json(['created' => $created]);
    }

    public function readiness(Programme $programme): JsonResponse
    {
        $this->authorize('view', $programme);

        return response()->json($this->readinessService->forProgramme($programme));
    }
}
