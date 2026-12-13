<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreScorecardEntryRequest;
use App\Http\Requests\UpdateScorecardEntryRequest;
use App\Http\Resources\ScorecardEntryResource;
use App\Models\ScorecardEntry;
use App\Models\User;
use App\Policies\ScorecardEntryPolicy;
use App\Services\Scorecards\ScorecardService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;

class ScorecardEntryController extends Controller
{
    public function __construct(
        private readonly ScorecardService $scorecardService,
        private readonly ScorecardEntryPolicy $scorecardEntryPolicy,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', ScorecardEntry::class);

        $user = $request->user();
        $query = ScorecardEntry::query()->orderByDesc('week_ending');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        if ($request->filled('week_ending')) {
            $query->whereDate('week_ending', $request->string('week_ending'));
        }

        if (! $user->hasAnyRole(['admin', 'hr', 'executive'])) {
            if ($user->hasRole('hod') && $user->department_id !== null) {
                $query->whereHas('user', fn ($inner) => $inner->where('department_id', $user->department_id));
            } else {
                $query->where('user_id', $user->id);
            }
        }

        return ScorecardEntryResource::collection($query->paginate(25));
    }

    public function store(StoreScorecardEntryRequest $request): ScorecardEntryResource
    {
        $this->authorize('create', ScorecardEntry::class);

        $subject = User::query()->findOrFail($request->integer('user_id', $request->user()->id));
        abort_unless($this->scorecardEntryPolicy->createForUser($request->user(), $subject), 403);

        $entry = $this->scorecardService->saveEntry(
            $request->user(),
            $subject,
            Carbon::parse($request->string('week_ending')),
            $request->input('values', []),
            $request->boolean('serious_failure'),
        );

        return new ScorecardEntryResource($entry);
    }

    public function show(ScorecardEntry $scorecardEntry): ScorecardEntryResource
    {
        $this->authorize('view', $scorecardEntry);

        return new ScorecardEntryResource($scorecardEntry);
    }

    public function update(UpdateScorecardEntryRequest $request, ScorecardEntry $scorecardEntry): ScorecardEntryResource
    {
        $this->authorize('update', $scorecardEntry);

        $scorecardEntry->loadMissing(['user', 'definition']);
        $existingValues = [];
        foreach ((array) $scorecardEntry->values as $key => $row) {
            if (is_array($row)) {
                $existingValues[$key] = $row['value'] ?? null;
            }
        }

        $entry = $this->scorecardService->saveEntry(
            $request->user(),
            $scorecardEntry->user,
            Carbon::parse($scorecardEntry->week_ending),
            $request->input('values', $existingValues),
            $request->boolean('serious_failure', $scorecardEntry->serious_failure),
            $scorecardEntry->definition,
        );

        return new ScorecardEntryResource($entry);
    }
}