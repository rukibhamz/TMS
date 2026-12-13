<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\GenerateActivityReportRequest;
use App\Http\Resources\ActivityReportResource;
use App\Models\ActivityReport;
use App\Models\User;
use App\Policies\ActivityReportPolicy;
use App\Services\Reports\ActivityReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityReportController extends Controller
{
    public function __construct(
        private readonly ActivityReportService $activityReportService,
        private readonly ActivityReportPolicy $policy,
    ) {}

    public function preview(GenerateActivityReportRequest $request): JsonResponse
    {
        [$subject, $range, $anchor] = $this->resolveSubjectAndRange($request);
        $this->assertCanGenerate($request->user(), $subject);

        $report = $this->activityReportService->build($subject, $range, $anchor);

        if ($request->boolean('save')) {
            $saved = $this->activityReportService->save(
                $subject,
                $request->user(),
                $range,
                $anchor,
            );

            return response()->json([
                'data' => $report,
                'saved' => (new ActivityReportResource($saved))->resolve(),
            ]);
        }

        return response()->json(['data' => $report]);
    }

    public function exportCsv(GenerateActivityReportRequest $request): StreamedResponse
    {
        [$subject, $range, $anchor] = $this->resolveSubjectAndRange($request);
        $this->assertCanGenerate($request->user(), $subject);

        $report = $this->activityReportService->build($subject, $range, $anchor);
        $csv = $this->activityReportService->toCsv($report);
        $filename = sprintf(
            'activity-%s-%s-%s.csv',
            $range,
            $report['period_start'],
            $subject->id,
        );

        return response()->streamDownload(
            function () use ($csv): void {
                echo $csv;
            },
            $filename,
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', ActivityReport::class);

        $user = $request->user();
        $query = ActivityReport::query()->with('user')->orderByDesc('generated_at');

        if ($request->filled('user_id')) {
            $subject = User::query()->findOrFail($request->integer('user_id'));
            $this->assertCanGenerate($user, $subject);
            $query->where('user_id', $subject->id);
        } elseif ($user->hasRole('hod') && ! $user->hasAnyRole(['admin', 'executive', 'hr'])) {
            $query->whereHas('user', fn ($q) => $q->where('department_id', $user->department_id));
        } elseif (! $user->hasAnyRole(['admin', 'executive', 'hr'])) {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('range')) {
            $query->where('range_type', $request->string('range'));
        }

        return ActivityReportResource::collection($query->paginate(25));
    }

    public function show(ActivityReport $activityReport): ActivityReportResource
    {
        $activityReport->loadMissing('user');
        $this->authorize('view', $activityReport);

        return new ActivityReportResource($activityReport);
    }

    public function destroy(Request $request, ActivityReport $activityReport): Response
    {
        $activityReport->loadMissing('user');
        $this->authorize('view', $activityReport);

        $actor = $request->user();
        if (
            $activityReport->user_id !== $actor->id
            && ! $actor->hasAnyRole(['admin', 'hod'])
        ) {
            abort(403);
        }

        $activityReport->delete();

        return response()->noContent();
    }

    private function assertCanGenerate(User $actor, User $subject): void
    {
        if (! $this->policy->generate($actor, $subject)) {
            abort(403);
        }
    }

    /**
     * @return array{0: User, 1: string, 2: Carbon}
     */
    private function resolveSubjectAndRange(GenerateActivityReportRequest $request): array
    {
        $actor = $request->user();
        $subjectId = $request->integer('user_id') ?: $actor->id;
        $subject = User::query()->findOrFail($subjectId);
        $range = $request->string('range')->toString();
        $anchor = Carbon::parse($request->input('date', now()->toDateString()))->startOfDay();

        return [$subject, $range, $anchor];
    }
}
