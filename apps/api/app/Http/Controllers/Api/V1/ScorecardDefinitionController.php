<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreScorecardDefinitionRequest;
use App\Http\Requests\UpdateScorecardDefinitionRequest;
use App\Http\Resources\ScorecardDefinitionResource;
use App\Models\ScorecardDefinition;
use App\Models\ScorecardMeasure;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class ScorecardDefinitionController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', ScorecardDefinition::class);

        $query = ScorecardDefinition::query()
            ->with('measures')
            ->orderByDesc('id');

        if ($request->filled('role')) {
            $query->where('role', (string) $request->string('role'));
        }

        if ($request->filled('active')) {
            $query->where('active', $request->boolean('active'));
        }

        return ScorecardDefinitionResource::collection($query->paginate(25));
    }

    public function store(StoreScorecardDefinitionRequest $request): ScorecardDefinitionResource
    {
        $this->authorize('create', ScorecardDefinition::class);

        $definition = DB::transaction(function () use ($request): ScorecardDefinition {
            $definition = ScorecardDefinition::query()->create($request->safe()->except('measures'));
            $this->syncMeasures($definition, $request->validated('measures', []));

            return $definition;
        });

        return new ScorecardDefinitionResource($definition->load('measures'));
    }

    public function show(ScorecardDefinition $scorecardDefinition): ScorecardDefinitionResource
    {
        $this->authorize('view', $scorecardDefinition);

        return new ScorecardDefinitionResource($scorecardDefinition->load('measures'));
    }

    public function update(UpdateScorecardDefinitionRequest $request, ScorecardDefinition $scorecardDefinition): ScorecardDefinitionResource
    {
        $this->authorize('update', $scorecardDefinition);

        DB::transaction(function () use ($request, $scorecardDefinition): void {
            $scorecardDefinition->fill($request->safe()->except('measures'));
            $scorecardDefinition->save();

            if ($request->has('measures')) {
                $scorecardDefinition->measures()->delete();
                $this->syncMeasures($scorecardDefinition, $request->validated('measures', []));
            }
        });

        return new ScorecardDefinitionResource($scorecardDefinition->fresh()->load('measures'));
    }

    /**
     * @param  list<array<string, mixed>>  $measures
     */
    private function syncMeasures(ScorecardDefinition $definition, array $measures): void
    {
        foreach ($measures as $index => $measure) {
            ScorecardMeasure::query()->create([
                'definition_id' => $definition->id,
                'name' => $measure['name'],
                'weight' => $measure['weight'] ?? null,
                'target' => $measure['target'] ?? null,
                'source_type' => $measure['source_type'],
                'metric_key' => $measure['metric_key'] ?? null,
                'sort_order' => $measure['sort_order'] ?? $index,
            ]);
        }
    }
}