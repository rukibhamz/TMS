<?php

namespace App\Services\Routines;

use Carbon\CarbonInterface;

class WorkingDays
{
    public function isWorkingDay(CarbonInterface $date): bool
    {
        return $date->isWeekday();
    }
}
