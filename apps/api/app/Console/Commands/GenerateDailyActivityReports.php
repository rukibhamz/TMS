<?php

namespace App\Console\Commands;

use App\Models\ActivityReport;
use App\Models\User;
use App\Services\Reports\ActivityReportService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class GenerateDailyActivityReports extends Command
{
    protected $signature = 'reports:generate-activity
                            {--range=daily : daily, weekly, or monthly}
                            {--date= : Anchor date (Y-m-d), defaults to yesterday for daily}';

    protected $description = 'Auto-generate and save staff activity reports for the given range';

    public function handle(ActivityReportService $reports): int
    {
        $range = (string) $this->option('range');
        if (! in_array($range, [
            ActivityReport::RANGE_DAILY,
            ActivityReport::RANGE_WEEKLY,
            ActivityReport::RANGE_MONTHLY,
        ], true)) {
            $this->error('Invalid range.');

            return self::FAILURE;
        }

        $anchor = $this->option('date')
            ? Carbon::parse($this->option('date'))->startOfDay()
            : ($range === ActivityReport::RANGE_DAILY
                ? now()->subDay()->startOfDay()
                : now()->startOfDay());

        $users = User::query()->where('status', 'active')->orderBy('id')->get();
        $saved = 0;

        foreach ($users as $user) {
            $reports->save($user, $user, $range, $anchor);
            $saved++;
        }

        $this->info("Saved {$saved} {$range} activity report(s) for {$anchor->toDateString()}.");

        return self::SUCCESS;
    }
}
