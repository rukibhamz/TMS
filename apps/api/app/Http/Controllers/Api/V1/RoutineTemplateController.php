<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoutineTemplateRequest;
use App\Http\Requests\UpdateRoutineTemplateRequest;
use App\Http\Resources\RoutineTemplateResource;
use App\Models\RoutineTemplate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class RoutineTemplateController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', RoutineTemplate::class);

        $user = $request->user();

        $query = RoutineTemplate::query()->orderBy('id');

        if ($user->hasRole('hod') && ! $user->hasRole('admin')) {
            $query->where('department_id', $user->department_id);
        } elseif (! $user->hasAnyRole(['admin', 'executive', 'hr'])) {
            $query->where('department_id', $user->department_id);
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }

        return RoutineTemplateResource::collection($query->paginate(25));
    }

    public function store(StoreRoutineTemplateRequest $request): RoutineTemplateResource
    {
        $this->authorize('create', RoutineTemplate::class);

        $template = RoutineTemplate::query()->create($request->validated());

        return new RoutineTemplateResource($template);
    }

    public function show(RoutineTemplate $routineTemplate): RoutineTemplateResource
    {
        $this->authorize('view', $routineTemplate);

        return new RoutineTemplateResource($routineTemplate);
    }

    public function update(UpdateRoutineTemplateRequest $request, RoutineTemplate $routineTemplate): RoutineTemplateResource
    {
        $this->authorize('update', $routineTemplate);

        $routineTemplate->fill($request->validated());
        $routineTemplate->save();

        return new RoutineTemplateResource($routineTemplate);
    }

    public function destroy(RoutineTemplate $routineTemplate): Response
    {
        $this->authorize('delete', $routineTemplate);

        $routineTemplate->delete();

        return response()->noContent();
    }
}