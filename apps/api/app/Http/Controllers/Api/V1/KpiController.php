<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\RunKpiSnapshotsRequest;
use App\Http\Resources\KpiSnapshotResource;
use App\Models\Department;
use App\Models\KpiSnapshot;
use App\Models\Period;
use App\Models\User;
use App\Policies\KpiSnapshotPolicy;
use App\Services\Kpi\KpiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KpiController extends Controller
{
    public function __construct(
        private readonly KpiService $kpiService,
        private readonly KpiSnapshotPolicy $kpiSnapshotPolicy,
    ) {}

    public function showUser(Request $request, User $user): KpiSnapshotResource
    {
        abort_unless($this->kpiSnapshotPolicy->viewUser($request->user(), $user), 403);

        $period = $this->resolvePeriod($request);
        $snapshot = $this->kpiService->storeSnapshot(
            KpiSnapshot::ENTITY_USER,
            $user->id,
            $period,
            $request->boolean('force'),
        );

        return new KpiSnapshotResource($snapshot);
    }

    public function showDepartment(Request $request, Department $department): KpiSnapshotResource
    {
        abort_unless($this->kpiSnapshotPolicy->viewDepartment($request->user(), $department), 403);

        $period = $this->resolvePeriod($request);
        $snapshot = $this->kpiService->storeSnapshot(
            KpiSnapshot::ENTITY_DEPARTMENT,
            $department->id,
            $period,
            $request->boolean('force'),
        );

        return new KpiSnapshotResource($snapshot);
    }

    public function showOrganization(Request $request): KpiSnapshotResource
    {
        abort_unless($this->kpiSnapshotPolicy->viewOrganization($request->user()), 403);

        $period = $this->resolvePeriod($request);
        $snapshot = $this->kpiService->storeSnapshot(
            KpiSnapshot::ENTITY_ORGANIZATION,
            0,
            $period,
            $request->boolean('force'),
        );

        return new KpiSnapshotResource($snapshot);
    }

    public function runSnapshots(RunKpiSnapshotsRequest $request): JsonResponse
    {
        abort_unless($this->kpiSnapshotPolicy->runSnapshots($request->user()), 403);

        $period = Period::query()->findOrFail($request->integer('period_id'));
        $snapshots = $this->kpiService->runPeriodSnapshots($period, $request->boolean('force'));

        return response()->json([
            'period_id' => $period->id,
            'count' => $snapshots->count(),
            'data' => KpiSnapshotResource::collection($snapshots),
        ]);
    }

    private function resolvePeriod(Request $request): Period
    {
        if ($request->filled('period_id')) {
            return Period::query()->findOrFail($request->integer('period_id'));
        }

        $period = Period::query()
            ->where('status', Period::STATUS_OPEN)
            ->orderByDesc('starts_on')
            ->first();

        if ($period === null) {
            $period = Period::query()->orderByDesc('starts_on')->firstOrFail();
        }

        return $period;
    }
}