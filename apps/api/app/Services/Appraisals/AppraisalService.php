<?php

namespace App\Services\Appraisals;

use App\Models\Appraisal;
use App\Models\AppraisalCycle;
use App\Models\AppraisalScore;
use App\Models\Department;
use App\Models\Period;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AppraisalService
{
    public function openCycle(AppraisalCycle $cycle): AppraisalCycle
    {
        $this->assertPeriodOpen($cycle);

        if ($cycle->criteria()->count() === 0) {
            throw new InvalidArgumentException('Appraisal cycle must have at least one criterion before opening.');
        }

        $cycle->status = AppraisalCycle::STATUS_OPEN;
        $cycle->opens_on ??= Carbon::today();
        $cycle->save();

        return $cycle;
    }

    public function ensureDraftsForDepartment(AppraisalCycle $cycle, Department $department): int
    {
        $this->assertCycleOpen($cycle);

        $hod = User::query()
            ->where('department_id', $department->id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'hod'))
            ->first();

        if ($hod === null) {
            throw new InvalidArgumentException('Department has no HOD to act as appraiser.');
        }

        $staff = User::query()
            ->where('department_id', $department->id)
            ->where('status', '!=', 'deactivated')
            ->whereHas('roles', fn ($q) => $q->where('name', 'staff'))
            ->get();

        $created = 0;

        foreach ($staff as $member) {
            $appraisal = Appraisal::query()->firstOrCreate(
                [
                    'cycle_id' => $cycle->id,
                    'user_id' => $member->id,
                ],
                [
                    'appraiser_id' => $hod->id,
                    'status' => Appraisal::STATUS_DRAFT,
                ],
            );

            if ($appraisal->wasRecentlyCreated) {
                $created++;
            }
        }

        return $created;
    }

    /**
     * @param  list<array{criterion_id: int, score: float|string, comment?: string|null}>  $scores
     */
    public function saveScores(Appraisal $appraisal, array $scores): Appraisal
    {
        $this->assertCycleOpen($appraisal->cycle);
        $this->assertPeriodOpen($appraisal->cycle);

        if (! in_array($appraisal->status, [Appraisal::STATUS_DRAFT, Appraisal::STATUS_DISPUTED], true)) {
            throw new InvalidArgumentException('Scores can only be edited while the appraisal is a draft or disputed.');
        }

        $appraisal->loadMissing('cycle.criteria');

        DB::transaction(function () use ($appraisal, $scores): void {
            foreach ($scores as $row) {
                $scoreValue = (float) $row['score'];
                $comment = $row['comment'] ?? null;

                $this->assertScoreComment($scoreValue, $comment);

                AppraisalScore::query()->updateOrCreate(
                    [
                        'appraisal_id' => $appraisal->id,
                        'criterion_id' => (int) $row['criterion_id'],
                    ],
                    [
                        'score' => number_format($scoreValue, 1, '.', ''),
                        'comment' => $comment,
                    ],
                );
            }
        });

        return $appraisal->fresh(['scores', 'cycle.criteria']);
    }

    public function submit(Appraisal $appraisal): Appraisal
    {
        $this->assertCycleOpen($appraisal->cycle);
        $this->assertPeriodOpen($appraisal->cycle);

        if ($appraisal->status !== Appraisal::STATUS_DRAFT && $appraisal->status !== Appraisal::STATUS_DISPUTED) {
            throw new InvalidArgumentException('Only draft or disputed appraisals can be submitted.');
        }

        $this->assertScoresComplete($appraisal);

        $appraisal->status = Appraisal::STATUS_SUBMITTED;
        $appraisal->submitted_at = Carbon::now();
        $appraisal->disputed_at = null;
        $appraisal->dispute_reason = null;
        $appraisal->total_score = $this->computeTotalScore($appraisal);
        $appraisal->save();

        return $appraisal->fresh(['scores', 'cycle.criteria']);
    }

    public function acknowledge(Appraisal $appraisal): Appraisal
    {
        if ($appraisal->status !== Appraisal::STATUS_SUBMITTED) {
            throw new InvalidArgumentException('Only submitted appraisals can be acknowledged.');
        }

        $appraisal->status = Appraisal::STATUS_ACKNOWLEDGED;
        $appraisal->acknowledged_at = Carbon::now();
        $appraisal->save();

        return $appraisal;
    }

    public function dispute(Appraisal $appraisal, string $reason): Appraisal
    {
        if ($appraisal->status !== Appraisal::STATUS_SUBMITTED) {
            throw new InvalidArgumentException('Only submitted appraisals can be disputed.');
        }

        $appraisal->status = Appraisal::STATUS_DISPUTED;
        $appraisal->disputed_at = Carbon::now();
        $appraisal->dispute_reason = $reason;
        $appraisal->acknowledged_at = null;
        $appraisal->save();

        return $appraisal;
    }

    public function finalize(Appraisal $appraisal): Appraisal
    {
        $this->assertPeriodOpen($appraisal->cycle);

        if (! in_array($appraisal->status, [Appraisal::STATUS_ACKNOWLEDGED, Appraisal::STATUS_DISPUTED], true)) {
            throw new InvalidArgumentException('Only acknowledged or disputed appraisals can be finalized.');
        }

        $appraisal->status = Appraisal::STATUS_FINALIZED;
        $appraisal->finalized_at = Carbon::now();
        $appraisal->total_score = $this->computeTotalScore($appraisal);
        $appraisal->save();

        return $appraisal;
    }

    public function computeTotalScore(Appraisal $appraisal): string
    {
        $appraisal->loadMissing(['scores.criterion', 'cycle.criteria']);

        $weightSum = 0.0;
        $weighted = 0.0;

        foreach ($appraisal->scores as $score) {
            $weight = (float) ($score->criterion->weight ?? 0);
            if ($weight <= 0) {
                continue;
            }

            $weighted += (float) $score->score * $weight;
            $weightSum += $weight;
        }

        if ($weightSum <= 0) {
            return '0.00';
        }

        return number_format($weighted / $weightSum, 2, '.', '');
    }

    private function assertScoreComment(float $score, ?string $comment): void
    {
        if (in_array($score, [1.0, 2.0, 5.0], true) && ! filled(trim((string) $comment))) {
            throw new InvalidArgumentException('A comment is required for scores of 1, 2, or 5.');
        }
    }

    private function assertScoresComplete(Appraisal $appraisal): void
    {
        $appraisal->loadMissing(['scores', 'cycle.criteria']);
        $criterionIds = $appraisal->cycle->criteria->pluck('id');
        $scoredIds = $appraisal->scores->pluck('criterion_id');

        if ($criterionIds->diff($scoredIds)->isNotEmpty()) {
            throw new InvalidArgumentException('All criteria must be scored before submit.');
        }

        foreach ($appraisal->scores as $score) {
            $this->assertScoreComment((float) $score->score, $score->comment);
        }
    }

    private function assertCycleOpen(AppraisalCycle $cycle): void
    {
        if ($cycle->status !== AppraisalCycle::STATUS_OPEN) {
            throw new InvalidArgumentException('Appraisal cycle is not open.');
        }
    }

    private function assertPeriodOpen(AppraisalCycle $cycle): void
    {
        $cycle->loadMissing('period');
        if ($cycle->period === null || $cycle->period->isClosed()) {
            throw new InvalidArgumentException('The appraisal period is closed.');
        }
    }
}