<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\DisputeAppraisalRequest;
use App\Http\Requests\UpdateAppraisalScoresRequest;
use App\Http\Resources\AppraisalResource;
use App\Models\Appraisal;
use App\Services\Appraisals\AppraisalService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AppraisalController extends Controller
{
    public function __construct(
        private readonly AppraisalService $appraisalService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Appraisal::class);

        $user = $request->user();
        $query = Appraisal::query()->with('scores')->orderByDesc('id');

        if ($request->filled('cycle_id')) {
            $query->where('cycle_id', $request->integer('cycle_id'));
        }

        if (! $user->hasAnyRole(['admin', 'hr', 'executive'])) {
            if ($user->hasRole('hod')) {
                $query->where(function ($inner) use ($user): void {
                    $inner->where('appraiser_id', $user->id)
                        ->orWhereHas('user', fn ($u) => $u->where('department_id', $user->department_id));
                });
            } else {
                $query->where('user_id', $user->id);
            }
        }

        return AppraisalResource::collection($query->paginate(25));
    }

    public function show(Appraisal $appraisal): AppraisalResource
    {
        $this->authorize('view', $appraisal);

        return new AppraisalResource($appraisal->load(['scores', 'cycle.criteria']));
    }

    public function update(UpdateAppraisalScoresRequest $request, Appraisal $appraisal): AppraisalResource
    {
        $this->authorize('updateScores', $appraisal);

        if ($request->filled('summary')) {
            $appraisal->summary = $request->string('summary');
            $appraisal->save();
        }

        $appraisal = $this->appraisalService->saveScores($appraisal, $request->validated('scores'));

        return new AppraisalResource($appraisal);
    }

    public function submit(Appraisal $appraisal): AppraisalResource
    {
        $this->authorize('submit', $appraisal);

        $appraisal = $this->appraisalService->submit($appraisal->load(['scores.criterion', 'cycle.criteria']));

        return new AppraisalResource($appraisal);
    }

    public function acknowledge(Appraisal $appraisal): AppraisalResource
    {
        $this->authorize('acknowledge', $appraisal);

        $appraisal = $this->appraisalService->acknowledge($appraisal);

        return new AppraisalResource($appraisal);
    }

    public function dispute(DisputeAppraisalRequest $request, Appraisal $appraisal): AppraisalResource
    {
        $this->authorize('dispute', $appraisal);

        $appraisal = $this->appraisalService->dispute($appraisal, $request->string('reason'));

        return new AppraisalResource($appraisal);
    }

    public function finalize(Appraisal $appraisal): AppraisalResource
    {
        $this->authorize('finalize', $appraisal);

        $appraisal = $this->appraisalService->finalize($appraisal->load(['scores.criterion', 'cycle.criteria']));

        return new AppraisalResource($appraisal);
    }
}