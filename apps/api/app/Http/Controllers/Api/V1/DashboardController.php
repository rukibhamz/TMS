<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDashboardRequest;
use App\Http\Requests\UpdateDashboardRequest;
use App\Http\Resources\DashboardResource;
use App\Models\Dashboard;
use App\Models\DashboardWidget;
use App\Services\Metrics\MetricsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __construct(
        private readonly MetricsService $metricsService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Dashboard::class);

        $user = $request->user();
        $query = Dashboard::query()->with('widgets')->orderBy('name');

        if ($user->hasAnyRole(['admin', 'hr', 'executive'])) {
            return DashboardResource::collection($query->paginate(25));
        }

        if ($user->hasRole('hod') && $user->department_id !== null) {
            $query->where(function ($inner) use ($user): void {
                $inner->where(function ($operational) use ($user): void {
                    $operational->where('type', Dashboard::TYPE_OPERATIONAL)
                        ->where('department_id', $user->department_id);
                })->orWhere(function ($chart) use ($user): void {
                    $chart->where('type', Dashboard::TYPE_CHART)
                        ->where('owner_user_id', $user->id);
                });
            });
        } else {
            $query->where(function ($inner) use ($user): void {
                $inner->where(function ($operational) use ($user): void {
                    $operational->where('type', Dashboard::TYPE_OPERATIONAL)
                        ->where('department_id', $user->department_id);
                })->orWhere(function ($chart) use ($user): void {
                    $chart->where('type', Dashboard::TYPE_CHART)
                        ->where('owner_user_id', $user->id);
                });
            });
        }

        return DashboardResource::collection($query->paginate(25));
    }

    public function store(StoreDashboardRequest $request): DashboardResource
    {
        $this->authorize('create', Dashboard::class);

        $user = $request->user();
        $type = $request->string('type', Dashboard::TYPE_OPERATIONAL)->toString();
        if (! $user->hasAnyRole(['admin', 'hr', 'executive'])) {
            abort_if($request->filled('department_id') && $request->integer('department_id') !== $user->department_id, 403);
            abort_if($request->filled('owner_user_id') && $request->integer('owner_user_id') !== $user->id, 403);
            abort_if($type === Dashboard::TYPE_OPERATIONAL && (! $user->hasRole('hod') || ! $user->department_id), 403);
        }

        $dashboard = Dashboard::query()->create([
            'department_id' => $request->input('department_id', $user->department_id),
            'name' => $request->string('name'),
            'layout' => $request->input('layout'),
            'type' => $type,
            'owner_user_id' => $type === Dashboard::TYPE_CHART
                ? $request->integer('owner_user_id', $user->id)
                : null,
        ]);

        $this->syncWidgets($dashboard, $request->input('widgets', []));

        return new DashboardResource($dashboard->load('widgets'));
    }

    public function show(Request $request, Dashboard $dashboard): DashboardResource
    {
        $this->authorize('view', $dashboard);

        return new DashboardResource($dashboard->load('widgets'));
    }

    public function update(UpdateDashboardRequest $request, Dashboard $dashboard): DashboardResource
    {
        $this->authorize('update', $dashboard);

        $fields = $request->user()->hasAnyRole(['admin', 'hr', 'executive'])
            ? ['department_id', 'name', 'layout', 'type', 'owner_user_id']
            : ['name', 'layout'];
        $dashboard->fill($request->only($fields));
        $dashboard->save();

        if ($request->has('widgets')) {
            $this->syncWidgets($dashboard, $request->input('widgets', []));
        }

        return new DashboardResource($dashboard->load('widgets'));
    }

    public function destroy(Dashboard $dashboard): JsonResponse
    {
        $this->authorize('delete', $dashboard);
        $dashboard->delete();

        return response()->json([], 204);
    }

    public function data(Request $request, Dashboard $dashboard): JsonResponse
    {
        $this->authorize('view', $dashboard);

        $dashboard->load('widgets');
        $asOf = Carbon::now();

        $baseFilters = [];
        if ($dashboard->department_id !== null) {
            $baseFilters['department_id'] = $dashboard->department_id;
        }

        if ($request->filled('period_id')) {
            $baseFilters['period_id'] = $request->integer('period_id');
        }

        $widgets = [];
        foreach ($dashboard->widgets as $widget) {
            $custom = $widget->config['filters'] ?? [];
            $filters = array_merge(is_array($custom) ? $custom : [], $baseFilters);
            try {
                $metric = $this->metricsService->queryFor($request->user(), $widget->metric_key, $filters);
            } catch (\InvalidArgumentException $exception) {
                abort(422, $exception->getMessage());
            }
            $asOf = Carbon::parse($metric['as_of']);

            $widgets[] = [
                'id' => $widget->id,
                'type' => $widget->type,
                'metric_key' => $widget->metric_key,
                'title' => $widget->title,
                'metric' => $metric,
            ];
        }

        return response()->json([
            'dashboard_id' => $dashboard->id,
            'as_of' => $asOf->toIso8601String(),
            'widgets' => $widgets,
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $widgets
     */
    private function syncWidgets(Dashboard $dashboard, array $widgets): void
    {
        $dashboard->widgets()->delete();

        foreach ($widgets as $index => $widgetData) {
            DashboardWidget::query()->create([
                'dashboard_id' => $dashboard->id,
                'type' => (string) $widgetData['type'],
                'metric_key' => (string) $widgetData['metric_key'],
                'title' => $widgetData['title'] ?? null,
                'config' => $widgetData['config'] ?? null,
                'sort_order' => (int) ($widgetData['sort_order'] ?? $index),
            ]);
        }
    }
}
