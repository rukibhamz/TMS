<?php

namespace App\Services\Goals;

use App\Models\Goal;
use App\Models\User;
use InvalidArgumentException;

class GoalProgressService
{
    public function progressFor(Goal $goal): string
    {
        $goal->loadMissing('children');

        if ($goal->progress_override !== null) {
            return $this->clamp((string) $goal->progress_override);
        }

        $children = $goal->children->filter(fn (Goal $child) => $child->status === Goal::STATUS_ACTIVE);

        if ($children->isNotEmpty()) {
            return $this->weightedChildrenProgress($children);
        }

        if ($goal->target_value === null || bccomp((string) $goal->target_value, '0', 4) === 0) {
            return '0';
        }

        $ratio = bcdiv((string) $goal->current_value, (string) $goal->target_value, 6);

        return $this->clamp($ratio);
    }

    public function setOverride(Goal $goal, User $actor, string $progress, ?string $reason): Goal
    {
        if ($reason === null || trim($reason) === '') {
            throw new InvalidArgumentException('Progress override requires a reason.');
        }

        $goal->progress_override = $this->clamp($progress);
        $goal->progress_override_reason = $reason;
        $goal->save();

        return $goal->fresh();
    }

    public function clearOverride(Goal $goal, User $actor): Goal
    {
        $goal->progress_override = null;
        $goal->progress_override_reason = null;
        $goal->save();

        return $goal->fresh();
    }

    public function recomputeAncestors(Goal $goal): void
    {
        $parentId = $goal->parent_goal_id;

        while ($parentId !== null) {
            /** @var Goal|null $parent */
            $parent = Goal::query()->find($parentId);

            if ($parent === null) {
                break;
            }

            $parent->touch();
            $parentId = $parent->parent_goal_id;
        }
    }

    /**
     * @param  iterable<int, Goal>  $children
     */
    private function weightedChildrenProgress(iterable $children): string
    {
        $weightedSum = '0';
        $totalWeight = '0';

        foreach ($children as $child) {
            $weight = (string) $child->weight;
            $progress = $this->progressFor($child);
            $weightedSum = bcadd($weightedSum, bcmul($progress, $weight, 6), 6);
            $totalWeight = bcadd($totalWeight, $weight, 6);
        }

        if (bccomp($totalWeight, '0', 6) === 0) {
            return '0';
        }

        return $this->clamp(bcdiv($weightedSum, $totalWeight, 6));
    }

    private function clamp(string $value): string
    {
        if (bccomp($value, '0', 6) < 0) {
            return '0';
        }

        if (bccomp($value, '1', 6) > 0) {
            return '1';
        }

        return bcadd($value, '0', 4);
    }
}