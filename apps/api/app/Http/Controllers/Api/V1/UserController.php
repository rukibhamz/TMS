<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', User::class);

        $actor = request()->user();
        $query = User::query()
            ->with(['roles', 'department', 'manager'])
            ->orderBy('name')->orderBy('id');

        if ($actor && $actor->hasRole('hod') && ! $actor->hasRole('admin')) {
            abort_if($actor->department_id === null, 403);
            $query->where('department_id', $actor->department_id);
        }

        return UserResource::collection($query->paginate(25));
    }

    public function show(User $user): UserResource
    {
        $this->authorize('view', $user);

        $user->load(['roles', 'department', 'manager']);

        return new UserResource($user);
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $this->authorize('update', $user);

        $validated = $request->validated();
        $roles = $validated['roles'] ?? null;
        unset($validated['roles']);

        $user->fill($validated);
        $user->save();

        if ($roles !== null) {
            $user->syncRoles($roles);
        }

        $user->load(['roles', 'department', 'manager']);

        return new UserResource($user);
    }
}
