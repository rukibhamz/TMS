<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommitmentRequest;
use App\Http\Requests\UpdateCommitmentRequest;
use App\Http\Resources\CommitmentResource;
use App\Models\Commitment;
use App\Models\Programme;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CommitmentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Commitment::class);

        $user = $request->user();
        $query = Commitment::query()->with('programme')->orderByDesc('id');

        if ($request->filled('programme_id')) {
            $query->where('programme_id', $request->integer('programme_id'));
        }

        if (! $user->hasAnyRole(['admin', 'executive', 'hr'])) {
            $query->whereHas('programme', fn ($inner) => $inner->where('department_id', $user->department_id));
        }

        return CommitmentResource::collection($query->paginate(25));
    }

    public function store(StoreCommitmentRequest $request): CommitmentResource
    {
        $this->authorize('create', Commitment::class);

        $programme = Programme::query()->findOrFail($request->integer('programme_id'));
        $this->authorize('view', $programme);

        $commitment = Commitment::query()->create($request->validated());

        return new CommitmentResource($commitment);
    }

    public function show(Commitment $commitment): CommitmentResource
    {
        $this->authorize('view', $commitment);

        return new CommitmentResource($commitment);
    }

    public function update(UpdateCommitmentRequest $request, Commitment $commitment): CommitmentResource
    {
        $this->authorize('update', $commitment);

        $commitment->fill($request->validated());
        $commitment->save();

        return new CommitmentResource($commitment);
    }

    public function destroy(Commitment $commitment): Response
    {
        $this->authorize('delete', $commitment);

        $commitment->delete();

        return response()->noContent();
    }
}