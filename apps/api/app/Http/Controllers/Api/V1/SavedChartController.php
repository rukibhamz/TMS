<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSavedChartRequest;
use App\Http\Requests\UpdateSavedChartRequest;
use App\Http\Resources\SavedChartResource;
use App\Models\Dashboard;
use App\Models\SavedChart;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SavedChartController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', SavedChart::class);

        $user = $request->user();
        $query = SavedChart::query()->orderByDesc('updated_at');

        if (! $user->hasAnyRole(['admin', 'hr', 'executive'])) {
            $query->where('owner_id', $user->id);
        }

        return SavedChartResource::collection($query->paginate(25));
    }

    public function store(StoreSavedChartRequest $request): SavedChartResource
    {
        $this->authorize('create', SavedChart::class);

        if ($request->filled('dashboard_id')) {
            $dashboard = Dashboard::query()->findOrFail($request->integer('dashboard_id'));
            $this->authorize('update', $dashboard);
        }

        $chart = SavedChart::query()->create([
            'owner_id' => $request->user()->id,
            'title' => $request->string('title'),
            'definition' => $request->input('definition'),
            'dashboard_id' => $request->input('dashboard_id'),
        ]);

        return new SavedChartResource($chart);
    }

    public function show(SavedChart $savedChart): SavedChartResource
    {
        $this->authorize('view', $savedChart);

        return new SavedChartResource($savedChart);
    }

    public function update(UpdateSavedChartRequest $request, SavedChart $savedChart): SavedChartResource
    {
        $this->authorize('update', $savedChart);

        if ($request->filled('dashboard_id')) {
            $dashboard = Dashboard::query()->findOrFail($request->integer('dashboard_id'));
            $this->authorize('update', $dashboard);
        }

        $savedChart->fill($request->only(['title', 'definition', 'dashboard_id']));
        $savedChart->save();

        return new SavedChartResource($savedChart);
    }

    public function destroy(SavedChart $savedChart): JsonResponse
    {
        $this->authorize('delete', $savedChart);
        $savedChart->delete();

        return response()->json([], 204);
    }
}