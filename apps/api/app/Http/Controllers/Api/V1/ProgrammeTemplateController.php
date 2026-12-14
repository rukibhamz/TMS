<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\SyncsProgrammeTemplateNested;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProgrammeTemplateRequest;
use App\Http\Requests\UpdateProgrammeTemplateRequest;
use App\Http\Resources\ProgrammeTemplateResource;
use App\Models\ProgrammeTemplate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ProgrammeTemplateController extends Controller
{
    use SyncsProgrammeTemplateNested;

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', ProgrammeTemplate::class);

        $user = $request->user();
        $query = ProgrammeTemplate::query()->with(['phases', 'items'])->orderBy('name');

        if ($user->hasRole('hod') && ! $user->hasRole('admin')) {
            $query->where('department_id', $user->department_id);
        } elseif (! $user->hasAnyRole(['admin', 'executive', 'hr'])) {
            $query->where('department_id', $user->department_id);
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }

        return ProgrammeTemplateResource::collection($query->paginate(25));
    }

    public function store(StoreProgrammeTemplateRequest $request): ProgrammeTemplateResource
    {
        $this->authorize('create', ProgrammeTemplate::class);
        if (! $request->user()->hasRole('admin')) {
            abort_unless($request->integer('department_id') === $request->user()->department_id, 403);
        }

        $validated = $request->validated();
        $phases = $validated['phases'] ?? null;
        $items = $validated['items'] ?? null;
        unset($validated['phases'], $validated['items']);

        $template = ProgrammeTemplate::query()->create($validated);

        $this->syncPhasesAndItems($template, $phases, $items);

        $template->load(['phases', 'items']);

        return new ProgrammeTemplateResource($template);
    }

    public function show(ProgrammeTemplate $programmeTemplate): ProgrammeTemplateResource
    {
        $this->authorize('view', $programmeTemplate);

        $programmeTemplate->load(['phases', 'items']);

        return new ProgrammeTemplateResource($programmeTemplate);
    }

    public function update(UpdateProgrammeTemplateRequest $request, ProgrammeTemplate $programmeTemplate): ProgrammeTemplateResource
    {
        $this->authorize('update', $programmeTemplate);

        $validated = $request->validated();
        $phases = $validated['phases'] ?? null;
        $items = $validated['items'] ?? null;
        unset($validated['phases'], $validated['items']);

        $programmeTemplate->fill($validated);
        $programmeTemplate->save();

        $this->syncPhasesAndItems($programmeTemplate, $phases, $items);

        $programmeTemplate->load(['phases', 'items']);

        return new ProgrammeTemplateResource($programmeTemplate);
    }

    public function destroy(ProgrammeTemplate $programmeTemplate): Response
    {
        $this->authorize('delete', $programmeTemplate);

        $programmeTemplate->delete();

        return response()->noContent();
    }
}
