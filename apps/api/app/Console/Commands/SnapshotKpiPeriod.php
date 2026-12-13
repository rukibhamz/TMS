<?php

namespace App\Console\Commands;

use App\Models\Period;
use App\Services\Kpi\KpiService;
use Illuminate\Console\Command;

class SnapshotKpiPeriod extends Command
{
    protected $signature = 'kpi:snapshot-period {period_id? : Period ID; defaults to latest open period} {--force : Recompute existing snapshots}';

    protected $description = 'Compute and store KPI snapshots for a period';

    public function handle(KpiService $kpiService): int
    {
        $period = $this->resolvePeriod();
        if ($period === null) {
            $this->error('No period found.');

            return self::FAILURE;
        }

        $snapshots = $kpiService->runPeriodSnapshots($period, $this->option('force'));

        $this->info("Stored {$snapshots->count()} KPI snapshot(s) for period {$period->id} ({$period->name}).");

        return self::SUCCESS;
    }

    private function resolvePeriod(): ?Period
    {
        if ($this->argument('period_id') !== null) {
            return Period::query()->find($this->argument('period_id'));
        }

        return Period::query()
            ->where('status', Period::STATUS_OPEN)
            ->orderByDesc('starts_on')
            ->first()
            ?? Period::query()->orderByDesc('starts_on')->first();
    }
}