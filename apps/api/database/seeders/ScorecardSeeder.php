<?php

namespace Database\Seeders;

use App\Models\ScorecardDefinition;
use App\Models\ScorecardMeasure;
use Illuminate\Database\Seeder;

class ScorecardSeeder extends Seeder
{
    public function run(): void
    {
        $definition = ScorecardDefinition::query()->firstOrCreate(
            [
                'role' => 'staff',
                'version' => 1,
            ],
            [
                'scoring_style' => ScorecardDefinition::SCORING_WEIGHTED,
                'name' => 'Staff weekly scorecard',
                'active' => true,
            ],
        );

        if ($definition->measures()->exists()) {
            return;
        }

        $measures = [
            ['name' => 'Tasks on time', 'weight' => '50.00', 'metric_key' => 'tasks_on_time_rate', 'sort_order' => 1],
            ['name' => 'Routine checks', 'weight' => '30.00', 'metric_key' => 'routine_checks_ticked_rate', 'sort_order' => 2],
            ['name' => 'Evidence compliance', 'weight' => '20.00', 'metric_key' => 'evidence_compliance_rate', 'sort_order' => 3],
        ];

        foreach ($measures as $measure) {
            ScorecardMeasure::query()->create([
                'definition_id' => $definition->id,
                'name' => $measure['name'],
                'weight' => $measure['weight'],
                'target' => null,
                'source_type' => ScorecardMeasure::SOURCE_AUTO,
                'metric_key' => $measure['metric_key'],
                'sort_order' => $measure['sort_order'],
            ]);
        }
    }
}