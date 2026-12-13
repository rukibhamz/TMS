<?php

namespace App\Policies\Concerns;

use App\Models\Goal;
use App\Models\Period;
use App\Models\Task;

trait ChecksOpenPeriod
{
    protected function periodIsOpen(?Period $period): bool
    {
        return $period !== null && ! $period->isClosed();
    }

    protected function goalPeriodIsOpen(Goal $goal): bool
    {
        $goal->loadMissing('period');

        return $this->periodIsOpen($goal->period);
    }

    protected function taskPeriodIsOpen(Task $task): bool
    {
        $task->loadMissing('goal.period');

        if ($task->goal_id === null) {
            return true;
        }

        return $this->periodIsOpen($task->goal?->period);
    }
}