<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreScheduleTemplateRequest;
use App\Http\Requests\UpdateScheduleTemplateRequest;
use App\Http\Resources\ScheduleTemplateResource;
use App\Models\ScheduleTemplate;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ScheduleTemplateController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', ScheduleTemplate::class);

        return ScheduleTemplateResource::collection(
            ScheduleTemplate::query()->orderBy('role')->orderBy('day_of_week')->paginate(50),
        );
    }

    public function store(StoreScheduleTemplateRequest $request): ScheduleTemplateResource
    {
        $this->authorize('create', ScheduleTemplate::class);

        $template = ScheduleTemplate::query()->create($request->validated());

        return new ScheduleTemplateResource($template);
    }

    public function show(ScheduleTemplate $scheduleTemplate): ScheduleTemplateResource
    {
        $this->authorize('view', $scheduleTemplate);

        return new ScheduleTemplateResource($scheduleTemplate);
    }

    public function update(UpdateScheduleTemplateRequest $request, ScheduleTemplate $scheduleTemplate): ScheduleTemplateResource
    {
        $this->authorize('update', $scheduleTemplate);

        $scheduleTemplate->fill($request->validated());
        $scheduleTemplate->save();

        return new ScheduleTemplateResource($scheduleTemplate);
    }

    public function destroy(ScheduleTemplate $scheduleTemplate): Response
    {
        $this->authorize('delete', $scheduleTemplate);

        $scheduleTemplate->delete();

        return response()->noContent();
    }
}