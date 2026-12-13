<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReviewRequest;
use App\Http\Requests\UpdateReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Programme;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ReviewController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Review::class);

        $user = $request->user();
        $query = Review::query()->with('programme')->orderByDesc('id');

        if ($request->filled('programme_id')) {
            $query->where('programme_id', $request->integer('programme_id'));
        }

        if (! $user->hasAnyRole(['admin', 'executive', 'hr'])) {
            $query->whereHas('programme', fn ($inner) => $inner->where('department_id', $user->department_id));
        }

        return ReviewResource::collection($query->paginate(25));
    }

    public function store(StoreReviewRequest $request): ReviewResource
    {
        $this->authorize('create', Review::class);

        $programme = Programme::query()->findOrFail($request->integer('programme_id'));
        $this->authorize('view', $programme);

        $review = Review::query()->create($request->validated());

        return new ReviewResource($review);
    }

    public function show(Review $review): ReviewResource
    {
        $this->authorize('view', $review);

        return new ReviewResource($review);
    }

    public function update(UpdateReviewRequest $request, Review $review): ReviewResource
    {
        $this->authorize('update', $review);

        $review->fill($request->validated());
        $review->save();

        return new ReviewResource($review);
    }

    public function destroy(Review $review): Response
    {
        $this->authorize('delete', $review);

        $review->delete();

        return response()->noContent();
    }
}