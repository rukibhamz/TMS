<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDepartmentRequest;
use App\Http\Requests\UpdateDepartmentRequest;
use App\Http\Resources\DepartmentResource;
use App\Models\Department;
use Illuminate\Http\Response;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DepartmentController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Department::class);

        $departments = Department::query()
            ->with(['parent', 'headUser'])
            ->orderBy('name')
            ->paginate(25);

        return DepartmentResource::collection($departments);
    }

    public function store(StoreDepartmentRequest $request): DepartmentResource
    {
        $this->authorize('create', Department::class);

        $department = Department::query()->create($request->validated());
        $department->load(['parent', 'headUser']);

        return new DepartmentResource($department);
    }

    public function show(Department $department): DepartmentResource
    {
        $this->authorize('view', $department);

        $department->load(['parent', 'headUser']);

        return new DepartmentResource($department);
    }

    public function update(UpdateDepartmentRequest $request, Department $department): DepartmentResource
    {
        $this->authorize('update', $department);

        $department->fill($request->validated());
        $department->save();
        $department->load(['parent', 'headUser']);

        return new DepartmentResource($department);
    }

    public function destroy(Department $department): Response
    {
        $this->authorize('delete', $department);

        $department->delete();

        return response()->noContent();
    }
}