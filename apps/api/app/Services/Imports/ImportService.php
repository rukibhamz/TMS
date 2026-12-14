<?php

namespace App\Services\Imports;

use App\Models\ImportJob;
use App\Models\Programme;
use App\Models\ProgrammeTemplate;
use App\Models\Task;
use App\Models\TaskEvent;
use App\Models\User;
use App\Services\Tasks\TaskService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

class ImportService
{
    public function __construct(private readonly TaskService $tasks) {}

    /**
     * Default logical field keys mapped to spreadsheet column headers.
     *
     * @var list<string>
     */
    public const DEFAULT_MAPPING_KEYS = [
        'ref',
        'title',
        'area_key',
        'owner_role',
        'offset_days',
        'due_date',
        'status',
        'programme_name',
    ];

    public function storeUpload(
        UploadedFile $file,
        int $departmentId,
        User $actor,
        string $sourceType = ImportJob::SOURCE_WORKBOOK,
    ): ImportJob {
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, ['csv', 'txt', 'xlsx'], true)) {
            throw new InvalidArgumentException('Only CSV or XLSX imports are supported.');
        }

        if ($extension === 'xlsx' && ! class_exists(IOFactory::class)) {
            throw new InvalidArgumentException(
                'XLSX imports require PhpSpreadsheet; upload CSV instead until the package is installed.',
            );
        }

        $storedName = uniqid('import_', true).'.'.$extension;
        $storedPath = $file->storeAs('imports', $storedName, 'local');

        if ($storedPath === false) {
            throw new RuntimeException('Failed to store import file.');
        }

        return ImportJob::query()->create([
            'department_id' => $departmentId,
            'created_by' => $actor->id,
            'source_type' => $sourceType,
            'file_name' => $file->getClientOriginalName(),
            'stored_path' => $storedPath,
            'status' => ImportJob::STATUS_UPLOADED,
        ]);
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array{rows: list<array<string, mixed>>, problems: list<array<string, mixed>>}
     */
    public function preview(ImportJob $importJob, array $options): array
    {
        $mapping = $this->resolveMapping($importJob, $options);
        $table = $this->parseFile($importJob);

        $rows = [];
        $problems = [];

        foreach ($table['rows'] as $index => $rawRow) {
            $mapped = $this->mapRow($table['headers'], $rawRow, $mapping);
            $rowProblems = $this->rowProblems($mapped, $index + 1);

            $rows[] = [
                'row' => $index + 1,
                'data' => $mapped,
                'problems' => $rowProblems,
            ];

            foreach ($rowProblems as $problem) {
                $problems[] = $problem;
            }
        }

        $report = [
            'row_count' => count($rows),
            'problem_count' => count($problems),
            'rows' => $rows,
            'problems' => $problems,
        ];

        $importJob->mapping = $mapping;
        $importJob->report = $report;
        $importJob->status = ImportJob::STATUS_PREVIEWED;
        $importJob->save();

        return [
            'rows' => $rows,
            'problems' => $problems,
        ];
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array{programme_id: int, created: int, updated: int, skipped: int}
     */
    public function commit(ImportJob $importJob, User $actor, array $options): array
    {
        $mapping = $this->resolveMapping($importJob, $options);
        $programme = $this->resolveProgramme($importJob, $options);

        $table = $this->parseFile($importJob);

        $created = 0;
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use (
            $table,
            $mapping,
            $programme,
            $actor,
            &$created,
            &$updated,
            &$skipped
        ): void {
            foreach ($table['rows'] as $index => $rawRow) {
                $mapped = $this->mapRow($table['headers'], $rawRow, $mapping);

                if (blank($mapped['ref'] ?? null) || blank($mapped['title'] ?? null)) {
                    $skipped++;

                    continue;
                }

                $dueDate = $this->parseDate($mapped['due_date'] ?? null);
                if ($dueDate === null && is_numeric($mapped['offset_days'] ?? null) && $programme->start_date !== null) {
                    $dueDate = $programme->start_date->copy()->addDays((int) $mapped['offset_days']);
                }

                if ($dueDate === null) {
                    $skipped++;

                    continue;
                }

                $status = $this->normalizeStatus($mapped['status'] ?? null);
                $status = $this->applyPastDueRule($status, $dueDate);

                $existing = Task::query()
                    ->where('programme_id', $programme->id)
                    ->where('ref', (string) $mapped['ref'])
                    ->first();

                $payload = [
                    'goal_id' => null,
                    'programme_id' => $programme->id,
                    'template_item_id' => null,
                    'ref' => (string) $mapped['ref'],
                    'phase_id' => null,
                    'area_key' => $mapped['area_key'] ?? null,
                    'owner_role' => $mapped['owner_role'] ?? null,
                    'title' => (string) $mapped['title'],
                    'priority' => Task::PRIORITY_MEDIUM,
                    'status' => $status,
                    'due_date' => $dueDate,
                ];

                if ($existing === null) {
                    $payload['created_by'] = $actor->id;
                    $payload['baseline_due_date'] = $dueDate;
                    $payload['assignee_id'] = null;

                    $task = Task::query()->create($payload);

                    TaskEvent::query()->create([
                        'task_id' => $task->id,
                        'actor_id' => $actor->id,
                        'type' => TaskEvent::TYPE_CREATED,
                        'new_value' => [
                            'import' => true,
                            'ref' => $task->ref,
                            'programme_id' => $programme->id,
                        ],
                    ]);

                    $created++;
                } else {
                    if ($actor->cannot('update', $existing)) {
                        $skipped++;

                        continue;
                    }
                    $this->tasks->update($existing, [
                        'title' => $payload['title'],
                        'area_key' => $payload['area_key'],
                        'owner_role' => $payload['owner_role'],
                    ], $actor);
                    $updated++;
                }
            }
        });

        $importJob->mapping = $mapping;
        $importJob->status = ImportJob::STATUS_COMMITTED;
        $importJob->report = array_merge($importJob->report ?? [], [
            'commit' => [
                'programme_id' => $programme->id,
                'created' => $created,
                'updated' => $updated,
                'skipped' => $skipped,
            ],
        ]);
        $importJob->save();

        return [
            'programme_id' => $programme->id,
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
        ];
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, string|null>
     */
    private function resolveMapping(ImportJob $importJob, array $options): array
    {
        /** @var array<string, string|null> $mapping */
        $mapping = $options['mapping'] ?? $importJob->mapping ?? [];

        if ($mapping === []) {
            return array_combine(self::DEFAULT_MAPPING_KEYS, self::DEFAULT_MAPPING_KEYS) ?: [];
        }

        return $mapping;
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function resolveProgramme(ImportJob $importJob, array $options): Programme
    {
        if (! empty($options['programme_id'])) {
            $programme = Programme::query()->findOrFail((int) $options['programme_id']);

            if ((int) $programme->department_id !== (int) $importJob->department_id) {
                throw new InvalidArgumentException('Programme does not belong to the import department.');
            }

            return $programme;
        }

        $name = $options['programme_name'] ?? null;
        if (blank($name)) {
            $names = collect($importJob->report['rows'] ?? [])->pluck('data.programme_name')->filter()->unique();
            $name = $names->count() === 1 ? $names->first() : null;
        }

        if (blank($name)) {
            throw new InvalidArgumentException('programme_id or programme_name is required to commit an import.');
        }

        return Programme::query()->firstOrCreate(
            [
                'department_id' => $importJob->department_id,
                'name' => (string) $name,
            ],
            [
                'type' => ProgrammeTemplate::TYPE_EVENT,
                'status' => Programme::STATUS_PLANNED,
                'date_status' => Programme::DATE_TO_BE_SET,
            ],
        );
    }

    /**
     * @return array{headers: list<string>, rows: list<list<string|null>>}
     */
    private function parseFile(ImportJob $importJob): array
    {
        $path = $importJob->stored_path;

        if (! Storage::disk('local')->exists($path)) {
            throw new InvalidArgumentException('Import file is missing.');
        }

        $fullPath = Storage::disk('local')->path($path);
        $extension = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));

        if ($extension === 'xlsx') {
            return $this->parseXlsx($fullPath);
        }

        return $this->parseCsv($fullPath);
    }

    /**
     * @return array{headers: list<string>, rows: list<list<string|null>>}
     */
    private function parseCsv(string $fullPath): array
    {
        $handle = fopen($fullPath, 'rb');

        if ($handle === false) {
            throw new RuntimeException('Unable to read CSV file.');
        }

        $headers = [];
        $rows = [];

        try {
            $lineIndex = 0;

            while (($cells = fgetcsv($handle, null, ',', '"', '')) !== false) {

                if ($lineIndex === 0) {
                    $headers = array_map(fn ($value): string => trim((string) $value), $cells);
                    $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
                    $lineIndex++;

                    continue;
                }

                if ($this->rowIsEmpty($cells)) {
                    continue;
                }

                $rows[] = array_map(fn ($value) => $value === null || $value === '' ? null : trim((string) $value), $cells);
            }
        } finally {
            fclose($handle);
        }

        return ['headers' => $headers, 'rows' => $rows];
    }

    /**
     * @return array{headers: list<string>, rows: list<list<string|null>>}
     */
    private function parseXlsx(string $fullPath): array
    {
        if (! class_exists(IOFactory::class)) {
            throw new InvalidArgumentException(
                'XLSX imports require PhpSpreadsheet; upload CSV instead until the package is installed.',
            );
        }

        $spreadsheet = IOFactory::load($fullPath);
        $sheet = $spreadsheet->getActiveSheet();
        $matrix = $sheet->toArray(null, true, true, false);

        if ($matrix === []) {
            return ['headers' => [], 'rows' => []];
        }

        $headers = array_map(fn ($value): string => trim((string) $value), array_shift($matrix));
        $rows = [];

        foreach ($matrix as $row) {
            if ($this->rowIsEmpty($row)) {
                continue;
            }

            $rows[] = array_map(fn ($value) => $value === null || $value === '' ? null : trim((string) $value), $row);
        }

        return ['headers' => $headers, 'rows' => $rows];
    }

    /**
     * @param  list<string>  $headers
     * @param  list<string|null>  $rawRow
     * @param  array<string, string|null>  $mapping
     * @return array<string, mixed>
     */
    private function mapRow(array $headers, array $rawRow, array $mapping): array
    {
        $headerIndex = [];
        foreach ($headers as $index => $header) {
            $headerIndex[$header] = $index;
        }

        $mapped = [];

        foreach ($mapping as $field => $column) {
            if ($column === null || $column === '') {
                $mapped[$field] = null;

                continue;
            }

            $idx = $headerIndex[$column] ?? null;
            $mapped[$field] = $idx === null ? null : ($rawRow[$idx] ?? null);
        }

        return $mapped;
    }

    /**
     * @param  array<string, mixed>  $mapped
     * @return list<array{row: int, code: string, message: string}>
     */
    private function rowProblems(array $mapped, int $rowNumber): array
    {
        $problems = [];

        if (blank($mapped['ref'] ?? null)) {
            $problems[] = [
                'row' => $rowNumber,
                'code' => 'missing_ref',
                'message' => 'Reference is required.',
            ];
        }

        if (blank($mapped['title'] ?? null)) {
            $problems[] = [
                'row' => $rowNumber,
                'code' => 'missing_title',
                'message' => 'Title is required.',
            ];
        }

        $due = $this->parseDate($mapped['due_date'] ?? null);
        if ($due === null && ! is_numeric($mapped['offset_days'] ?? null)) {
            $problems[] = [
                'row' => $rowNumber,
                'code' => 'missing_due_date',
                'message' => 'Missing or invalid due date. This row will be skipped.',
            ];
        }
        if ($due !== null && $due->lt(Carbon::now()->startOfDay())) {
            $status = $this->normalizeStatus($mapped['status'] ?? null);
            if (! in_array($status, [Task::STATUS_DONE, Task::STATUS_N_A], true)) {
                $problems[] = [
                    'row' => $rowNumber,
                    'code' => 'past_due_to_verify',
                    'message' => 'Past due date will import as to_verify unless already done.',
                ];
            }
        }

        return $problems;
    }

    private function normalizeStatus(?string $status): string
    {
        $status = strtolower(trim((string) $status));

        return match ($status) {
            Task::STATUS_DONE, 'complete', 'completed' => Task::STATUS_DONE,
            Task::STATUS_IN_PROGRESS, 'in progress' => Task::STATUS_IN_PROGRESS,
            Task::STATUS_BLOCKED => Task::STATUS_BLOCKED,
            Task::STATUS_TO_VERIFY, 'to verify' => Task::STATUS_TO_VERIFY,
            Task::STATUS_N_A, 'n/a', 'na' => Task::STATUS_N_A,
            default => Task::STATUS_NOT_STARTED,
        };
    }

    private function applyPastDueRule(string $status, Carbon $dueDate): string
    {
        if ($status === Task::STATUS_DONE || $status === Task::STATUS_N_A) {
            return $status;
        }

        if ($dueDate->lt(Carbon::now()->startOfDay())) {
            return Task::STATUS_TO_VERIFY;
        }

        return $status;
    }

    private function parseDate(?string $value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }

        // Do not let the date parser roll an impossible date forward or invent missing parts.
        $parts = date_parse($value);
        if ($parts['error_count'] || $parts['warning_count'] || isset($parts['relative'])
            || ! $parts['year'] || ! $parts['month'] || ! $parts['day']) {
            return null;
        }

        return Carbon::createMidnightDate($parts['year'], $parts['month'], $parts['day']);
    }

    /**
     * @param  array<int, mixed>  $cells
     */
    private function rowIsEmpty(array $cells): bool
    {
        foreach ($cells as $cell) {
            if ($cell !== null && trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }
}
