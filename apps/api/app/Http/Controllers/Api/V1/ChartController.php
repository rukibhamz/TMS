<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChartQueryRequest;
use App\Services\Metrics\MetricsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use InvalidArgumentException;

class ChartController extends Controller
{
    public function __construct(
        private readonly MetricsService $metricsService,
    ) {}

    public function query(ChartQueryRequest $request): JsonResponse
    {
        $metricKey = $request->string('metric_key')->toString();
        $filters = $request->input('filters', []);

        try {
            $result = $this->metricsService->query($metricKey, is_array($filters) ? $filters : []);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'data' => $result,
            'chart_type' => $request->input('chart_type'),
        ]);
    }

    public function exportCsv(Request $request): Response
    {
        $validated = $request->validate([
            'metric_key' => ['required', 'string', 'max:120'],
            'filters' => ['nullable', 'array'],
        ]);

        try {
            $result = $this->metricsService->query(
                (string) $validated['metric_key'],
                is_array($validated['filters'] ?? null) ? $validated['filters'] : [],
            );
        } catch (InvalidArgumentException $exception) {
            abort(422, $exception->getMessage());
        }

        $csv = $this->metricToCsv($result);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="chart-export.csv"',
        ]);
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function metricToCsv(array $result): string
    {
        $type = (string) ($result['type'] ?? '');

        if ($type === 'series' && isset($result['series']) && is_array($result['series'])) {
            $lines = ['label,value'];
            foreach ($result['series'] as $point) {
                $point = (array) $point;
                $lines[] = sprintf(
                    '%s,%s',
                    $this->escapeCsv((string) ($point['label'] ?? '')),
                    $this->escapeCsv((string) ($point['value'] ?? '')),
                );
            }

            return implode("\n", $lines)."\n";
        }

        if ($type === 'table' && isset($result['rows']) && is_array($result['rows'])) {
            $columns = (array) ($result['columns'] ?? []);
            if ($columns === [] && $result['rows'] !== []) {
                $columns = array_keys((array) $result['rows'][0]);
            }

            $lines = [implode(',', array_map(fn ($col) => $this->escapeCsv((string) $col), $columns))];
            foreach ($result['rows'] as $row) {
                $row = (array) $row;
                $values = [];
                foreach ($columns as $column) {
                    $values[] = $this->escapeCsv((string) ($row[$column] ?? ''));
                }
                $lines[] = implode(',', $values);
            }

            return implode("\n", $lines)."\n";
        }

        $value = (string) ($result['value'] ?? '');
        $lines = ['metric_key,value'];
        $lines[] = sprintf(
            '%s,%s',
            $this->escapeCsv((string) ($result['metric_key'] ?? '')),
            $this->escapeCsv($value),
        );

        return implode("\n", $lines)."\n";
    }

    private function escapeCsv(string $value): string
    {
        if (str_contains($value, ',') || str_contains($value, '"') || str_contains($value, "\n")) {
            return '"'.str_replace('"', '""', $value).'"';
        }

        return $value;
    }
}