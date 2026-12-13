<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use App\Models\ProgrammeTemplate;
use App\Models\TemplateItem;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

trait SyncsProgrammeTemplateNested
{
    /**
     * @param  array<int, array<string, mixed>>|null  $phases
     * @param  array<int, array<string, mixed>>|null  $items
     */
    protected function syncPhasesAndItems(ProgrammeTemplate $template, ?array $phases, ?array $items): void
    {
        if ($phases === null && $items === null) {
            return;
        }

        DB::transaction(function () use ($template, $phases, $items): void {
            $phaseIdByNo = [];

            if ($phases !== null) {
                $template->items()->delete();
                $template->phases()->delete();

                foreach ($phases as $phaseData) {
                    $phase = $template->phases()->create([
                        'phase_no' => (int) $phaseData['phase_no'],
                        'name' => (string) $phaseData['name'],
                        'window_start_days' => (int) $phaseData['window_start_days'],
                        'window_end_days' => (int) $phaseData['window_end_days'],
                        'day_band' => $phaseData['day_band'] ?? null,
                    ]);

                    $phaseIdByNo[$phase->phase_no] = $phase->id;
                }
            } else {
                foreach ($template->phases as $phase) {
                    $phaseIdByNo[$phase->phase_no] = $phase->id;
                }
            }

            if ($items === null) {
                return;
            }

            if ($phases === null) {
                $template->items()->delete();
            }

            foreach ($items as $itemData) {
                $phaseId = $itemData['phase_id'] ?? null;

                if ($phaseId === null && isset($itemData['phase_no'])) {
                    $phaseId = $phaseIdByNo[(int) $itemData['phase_no']] ?? null;
                }

                if ($phaseId === null) {
                    throw new InvalidArgumentException('Each template item requires phase_id or phase_no.');
                }

                TemplateItem::query()->create([
                    'template_id' => $template->id,
                    'phase_id' => (int) $phaseId,
                    'ref' => (string) $itemData['ref'],
                    'title' => (string) $itemData['title'],
                    'area_key' => $itemData['area_key'] ?? null,
                    'owner_role' => $itemData['owner_role'] ?? null,
                    'offset_days' => (int) ($itemData['offset_days'] ?? 0),
                ]);
            }
        });
    }
}