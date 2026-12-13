<?php

namespace App\Console\Commands;

use App\Services\Routines\RoutineOccurrenceService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CloseMissedRoutineChecks extends Command
{
    protected $signature = 'routines:close-missed {--date= : Close pending checks before this date (Y-m-d); defaults to today}';

    protected $description = 'Mark still-pending daily routine checks before the given date as missed';

    public function handle(RoutineOccurrenceService $occurrenceService): int
    {
        $before = $this->option('date')
            ? Carbon::parse($this->option('date'))->startOfDay()
            : today();

        $count = $occurrenceService->closeMissedBefore($before);

        $this->info("Marked {$count} routine check(s) as missed.");

        return self::SUCCESS;
    }
}