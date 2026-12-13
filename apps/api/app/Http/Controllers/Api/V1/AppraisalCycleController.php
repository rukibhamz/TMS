<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAppraisalCycleRequest;
use App\Http\Requests\UpdateAppraisalCycleRequest;
use App\Http\Resources\AppraisalCycleResource;
use App\Models\AppraisalCriterion;
use App\Models\AppraisalCycle;
use App\Services\Appraisals\AppraisalService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class AppraisalCycleController extends Controller
{
    public function __construct(
        private readonly AppraisalService $appraisalService,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', AppraisalCycle::class);

        $cycles = AppraisalCycle::query()
            ->with('criteria')
            ->orderByDesc('id')
            ->paginate(25);

        return AppraisalCycleResource::collection($cycles);
    }

    public function store(StoreAppraisalCycleRequest $request): AppraisalCycleResource
    {
        $this->authorize('create', AppraisalCycle::class);

        $cycle = DB::transaction(function () use ($request): AppraisalCycle {
            $cycle = AppraisalCycle::query()->create($request->safe()->except('criteria'));
            $this->syncCriteria($cycle, $request->validated('criteria', []));

            return $cycle;
        });

        return new AppraisalCycleResource($cycle->load('criteria'));
    }

    public function show(AppraisalCycle $appraisalCycle): AppraisalCycleResource
    {
        $this->authorize('view', $appraisalCycle);

        return new AppraisalCycleResource($appraisalCycle->load('criteria'));
    }

    public function update(UpdateAppraisalCycleRequest $request, AppraisalCycle $appraisalCycle): AppraisalCycleResource
    {
        $this->authorize('update', $appraisalCycle);

        DB::transaction(function () use ($request, $appraisalCycle): void {
            $appraisalCycle->fill($request->safe()->except('criteria'));
            $appraisalCycle->save();

            if ($request->has('criteria')) {
                $appraisalCycle->criteria()->delete();
                $this->syncCriteria($appraisalCycle, $request->validated('criteria', []));
            }
        });

        return new AppraisalCycleResource($appraisalCycle->fresh()->load('criteria'));
    }

    public function destroy(AppraisalCycle $appraisalCycle): Response
    {
        $this->authorize('delete', $appraisalCycle);

        $appraisalCycle->delete();

        return response()->noContent();
    }

    public function open(AppraisalCycle $appraisalCycle): AppraisalCycleResource
    {
        $this->authorize('open', $appraisalCycle);

        $cycle = $this->appraisalService->openCycle($appraisalCycle->load('criteria'));

        return new AppraisalCycleResource($cycle);
    }

    /**
     * @param  list<array<string, mixed>>  $criteria
     */
    private function syncCriteria(AppraisalCycle $cycle, array $criteria): void
    {
        foreach ($criteria as $row) {
            AppraisalCriterion::query()->create([
                'cycle_id' => $cycle->id,
                'name' => $row['name'],
                'description' => $row['description'] ?? null,
                'weight' => $row['weight'],
            ]);
        }
    }
}