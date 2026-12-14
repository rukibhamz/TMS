<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CommitImportRequest;
use App\Http\Requests\PreviewImportRequest;
use App\Http\Requests\StoreImportRequest;
use App\Http\Resources\ImportJobResource;
use App\Models\ImportJob;
use App\Services\Imports\ImportService;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

class ImportController extends Controller
{
    public function __construct(private readonly ImportService $importService) {}

    public function store(StoreImportRequest $request): ImportJobResource
    {
        $this->authorize('create', ImportJob::class);
        if (! $request->user()->hasRole('admin')) {
            abort_unless($request->integer('department_id') === $request->user()->department_id, 403);
        }

        try {
            $importJob = $this->importService->storeUpload(
                $request->file('file'),
                $request->integer('department_id'),
                $request->user(),
                $request->string('source_type', ImportJob::SOURCE_WORKBOOK)->toString(),
            );
        } catch (InvalidArgumentException $exception) {
            abort(422, $exception->getMessage());
        }

        return new ImportJobResource($importJob);
    }

    public function preview(PreviewImportRequest $request, ImportJob $importJob): JsonResponse
    {
        $this->authorize('preview', $importJob);

        $validated = $request->validated();

        $result = $this->importService->preview($importJob, $validated);

        return response()->json([
            'import_job' => new ImportJobResource($importJob->fresh()),
            'rows' => $result['rows'],
            'problems' => $result['problems'],
        ]);
    }

    public function commit(CommitImportRequest $request, ImportJob $importJob): JsonResponse
    {
        $this->authorize('commit', $importJob);

        try {
            $summary = $this->importService->commit($importJob, $request->user(), $request->validated());
        } catch (InvalidArgumentException $exception) {
            abort(422, $exception->getMessage());
        }

        return response()->json([
            'import_job' => new ImportJobResource($importJob->fresh()),
            'summary' => $summary,
        ]);
    }
}
