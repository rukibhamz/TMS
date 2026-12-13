<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOutputTargetRequest;
use App\Http\Requests\UpdateOutputTargetRequest;
use App\Http\Resources\OutputTargetResource;
use App\Models\OutputTarget;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class OutputTargetController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', OutputTarget::class);

        return OutputTargetResource::collection(
            OutputTarget::query()->orderBy('role')->orderBy('day_of_week')->paginate(50),
        );
    }

    public function store(StoreOutputTargetRequest $request): OutputTargetResource
    {
        $this->authorize('create', OutputTarget::class);

        $target = OutputTarget::query()->create($request->validated());

        return new OutputTargetResource($target);
    }

    public function show(OutputTarget $outputTarget): OutputTargetResource
    {
        $this->authorize('view', $outputTarget);

        return new OutputTargetResource($outputTarget);
    }

    public function update(UpdateOutputTargetRequest $request, OutputTarget $outputTarget): OutputTargetResource
    {
        $this->authorize('update', $outputTarget);

        $outputTarget->fill($request->validated());
        $outputTarget->save();

        return new OutputTargetResource($outputTarget);
    }

    public function destroy(OutputTarget $outputTarget): Response
    {
        $this->authorize('delete', $outputTarget);

        $outputTarget->delete();

        return response()->noContent();
    }
}