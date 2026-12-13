<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRiskRequest;
use App\Http\Requests\UpdateRiskRequest;
use App\Http\Resources\RiskResource;
use App\Models\Programme;
use App\Models\Risk;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class RiskController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Risk::class);

        $user = $request->user();
        $query = Risk::query()->with('programme')->orderByDesc('id');

        if ($request->filled('programme_id')) {
            $query->where('programme_id', $request->integer('programme_id'));
        }

        if (! $user->hasAnyRole(['admin', 'executive', 'hr'])) {
            $query->whereHas('programme', fn ($inner) => $inner->where('department_id', $user->department_id));
        }

        return RiskResource::collection($query->paginate(25));
    }

    public function store(StoreRiskRequest $request): RiskResource
    {
        $this->authorize('create', Risk::class);

        $programme = Programme::query()->findOrFail($request->integer('programme_id'));
        $this->authorize('view', $programme);

        $risk = Risk::query()->create($request->validated());

        return new RiskResource($risk);
    }

    public function show(Risk $risk): RiskResource
    {
        $this->authorize('view', $risk);

        return new RiskResource($risk);
    }

    public function update(UpdateRiskRequest $request, Risk $risk): RiskResource
    {
        $this->authorize('update', $risk);

        $risk->fill($request->validated());
        $risk->save();

        return new RiskResource($risk);
    }

    public function destroy(Risk $risk): Response
    {
        $this->authorize('delete', $risk);

        $risk->delete();

        return response()->noContent();
    }
}