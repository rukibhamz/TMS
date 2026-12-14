<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\GenerateScheduleWeekRequest;
use App\Http\Requests\StoreScheduleItemRequest;
use App\Http\Requests\UpdateScheduleItemRequest;
use App\Http\Resources\ScheduleItemResource;
use App\Models\ScheduleItem;
use App\Services\Schedule\ScheduleService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class ScheduleItemController extends Controller
{
    public function __construct(private readonly ScheduleService $scheduleService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', ScheduleItem::class);

        $user = $request->user();
        $query = ScheduleItem::query()->orderBy('date')->orderBy('start_time')->orderBy('id');
        if (! $user->hasAnyRole(['admin', 'executive', 'hr'])) {
            if ($user->hasRole('hod') && $user->department_id !== null) {
                $query->whereHas('user', fn ($q) => $q->where('department_id', $user->department_id));
            } else {
                $query->where('user_id', $user->id);
            }
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        if ($request->filled('week_start')) {
            $request->validate(['week_start' => ['date_format:Y-m-d']]);
            $start = Carbon::parse($request->input('week_start'))->startOfDay();
            $query->whereDate('date', '>=', $start)->whereDate('date', '<=', $start->copy()->addDays(6));
        }

        if ($request->filled('date')) {
            $query->whereDate('date', $request->string('date'));
        }

        return ScheduleItemResource::collection($query->paginate(50));
    }

    public function store(StoreScheduleItemRequest $request): ScheduleItemResource
    {
        $this->authorize('create', ScheduleItem::class);

        $item = ScheduleItem::query()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return new ScheduleItemResource($item);
    }

    public function show(ScheduleItem $scheduleItem): ScheduleItemResource
    {
        $this->authorize('view', $scheduleItem);

        return new ScheduleItemResource($scheduleItem);
    }

    public function update(UpdateScheduleItemRequest $request, ScheduleItem $scheduleItem): ScheduleItemResource
    {
        $this->authorize('update', $scheduleItem);

        $scheduleItem->fill($request->validated());
        if ($scheduleItem->isDirty(['start_time', 'end_time'])
            && substr($scheduleItem->start_time, 0, 5) >= substr($scheduleItem->end_time, 0, 5)) {
            throw ValidationException::withMessages(['end_time' => 'End time must be after start time.']);
        }
        $scheduleItem->save();

        return new ScheduleItemResource($scheduleItem);
    }

    public function destroy(ScheduleItem $scheduleItem): Response
    {
        $this->authorize('delete', $scheduleItem);

        $scheduleItem->delete();

        return response()->noContent();
    }

    public function generateWeek(GenerateScheduleWeekRequest $request): AnonymousResourceCollection
    {
        $this->authorize('generateWeek', ScheduleItem::class);

        $items = $this->scheduleService->generateWeekFromTemplate(
            $request->user(),
            Carbon::parse($request->string('week_start')),
        );

        return ScheduleItemResource::collection($items);
    }
}
