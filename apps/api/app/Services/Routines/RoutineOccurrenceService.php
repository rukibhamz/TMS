<?php

namespace App\Services\Routines;

use App\Models\RoutineCheck;
use App\Models\RoutineTemplate;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoutineOccurrenceService
{
    public function __construct(
        private readonly WorkingDays $workingDays,
    ) {}

    public function ensureForDate(CarbonInterface $date, ?User $forUser = null): void
    {
        $day = Carbon::parse($date)->startOfDay();

        $templates = RoutineTemplate::query()
            ->where('active', true)
            ->get();

        foreach ($templates as $template) {
            if (! $this->isDueOn($template, $day)) {
                continue;
            }

            foreach ($this->eligibleUsers($template, $forUser) as $user) {
                RoutineCheck::query()->firstOrCreate(
                    [
                        'template_id' => $template->id,
                        'user_id' => $user->id,
                        'occurrence_on' => $day->toDateString(),
                    ],
                    [
                        'status' => RoutineCheck::STATUS_PENDING,
                    ],
                );
            }
        }
    }

    public function isDueOn(RoutineTemplate $template, CarbonInterface $date): bool
    {
        $day = Carbon::parse($date);

        return match ($template->frequency) {
            RoutineTemplate::FREQUENCY_DAILY => $this->workingDays->isWorkingDay($day),
            RoutineTemplate::FREQUENCY_WEEKLY => $day->isMonday(),
            RoutineTemplate::FREQUENCY_MONTHLY => $day->day === 1,
            default => false,
        };
    }

    public function complete(RoutineCheck $check, User $actor, ?string $note = null): RoutineCheck
    {
        $this->assertPending($check);

        $check->status = RoutineCheck::STATUS_DONE;
        $check->done_by = $actor->id;
        $check->done_at = Carbon::now();
        $check->note = $note;
        $check->save();

        return $check->refresh();
    }

    public function skip(RoutineCheck $check, User $actor, ?string $note = null): RoutineCheck
    {
        $this->assertPending($check);

        $check->status = RoutineCheck::STATUS_SKIPPED;
        $check->done_by = $actor->id;
        $check->done_at = Carbon::now();
        $check->note = $note;
        $check->save();

        return $check->refresh();
    }

    public function closeMissedBefore(CarbonInterface $beforeDate): int
    {
        $before = Carbon::parse($beforeDate)->toDateString();

        return DB::transaction(function () use ($before): int {
            $checks = RoutineCheck::query()
                ->where('status', RoutineCheck::STATUS_PENDING)
                ->whereDate('occurrence_on', '<', $before)
                ->whereHas('template', function ($query): void {
                    $query->where('frequency', RoutineTemplate::FREQUENCY_DAILY);
                })
                ->get();

            $updated = 0;

            foreach ($checks as $check) {
                if ($check->occurrence_on === null) {
                    continue;
                }

                $occurrence = Carbon::parse($check->occurrence_on);

                if (! $this->workingDays->isWorkingDay($occurrence)) {
                    continue;
                }

                $check->status = RoutineCheck::STATUS_MISSED;
                $check->save();
                $updated++;
            }

            return $updated;
        });
    }

    /**
     * @return list<User>
     */
    private function eligibleUsers(RoutineTemplate $template, ?User $forUser): array
    {
        if ($template->assignee_user_id !== null) {
            $assignee = User::query()->find($template->assignee_user_id);

            if ($assignee === null || $assignee->isDeactivated()) {
                return [];
            }

            if ($forUser !== null && $forUser->id !== $assignee->id) {
                return [];
            }

            return [$assignee];
        }

        $query = User::query()
            ->where('department_id', $template->department_id)
            ->where('status', 'active')
            ->role($template->owner_role);

        if ($forUser !== null) {
            $query->whereKey($forUser->id);
        }

        return $query->get()->all();
    }

    private function assertPending(RoutineCheck $check): void
    {
        if ($check->status !== RoutineCheck::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'status' => 'Only pending routine checks can be completed or skipped.',
            ]);
        }
    }
}
