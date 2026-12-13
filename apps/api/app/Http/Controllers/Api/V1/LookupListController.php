<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateLookupListRequest;
use App\Http\Resources\LookupListResource;
use App\Models\LookupList;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LookupListController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', LookupList::class);

        $user = $request->user();
        $query = LookupList::query()->orderBy('list_key');

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        } elseif ($user->hasRole('hod') && ! $user->hasRole('admin')) {
            $query->where('department_id', $user->department_id);
        } elseif (! $user->hasAnyRole(['admin', 'executive', 'hr'])) {
            $query->where('department_id', $user->department_id);
        }

        return LookupListResource::collection($query->get());
    }

    public function updateOrCreate(UpdateLookupListRequest $request): LookupListResource
    {
        $validated = $request->validated();

        $user = $request->user();
        if ($user->hasRole('hod') && ! $user->hasRole('admin')
            && (int) $validated['department_id'] !== (int) $user->department_id) {
            abort(403);
        }

        $lookup = LookupList::query()->firstOrNew([
            'department_id' => $validated['department_id'],
            'list_key' => $validated['list_key'],
        ]);

        $this->authorize($lookup->exists ? 'update' : 'create', $lookup);

        $lookup->options = $validated['options'];
        $lookup->save();

        return new LookupListResource($lookup);
    }
}