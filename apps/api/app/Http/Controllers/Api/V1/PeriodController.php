<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePeriodRequest;
use App\Http\Requests\UpdatePeriodRequest;
use App\Http\Resources\PeriodResource;
use App\Models\Period;
use App\Services\Kpi\KpiService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class PeriodController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Period::class);

        $periods = Period::query()
            ->orderByDesc('starts_on')
            ->paginate(25);

        return PeriodResource::collection($periods);
    }

    public function store(StorePeriodRequest $request): PeriodResource
    {
        $this->authorize('create', Period::class);

        $period = Period::query()->create($request->validated());

        return new PeriodResource($period);
    }

    public function show(Period $period): PeriodResource
    {
        $this->authorize('view', $period);

        return new PeriodResource($period);
    }

    public function update(UpdatePeriodRequest $request, Period $period): PeriodResource
    {
        $this->authorize('update', $period);

        $period = DB::transaction(function () use ($period, $request): Period {
            $current = Period::query()->lockForUpdate()->findOrFail($period->id);
            $current->fill($request->validated());
            $current->save();
            if ($current->wasChanged('status') && $current->isClosed()) {
                app(KpiService::class)->runPeriodSnapshots($current);
            }

            return $current;
        });

        return new PeriodResource($period);
    }

    public function destroy(Period $period): Response
    {
        $this->authorize('delete', $period);

        $period->delete();

        return response()->noContent();
    }
}
