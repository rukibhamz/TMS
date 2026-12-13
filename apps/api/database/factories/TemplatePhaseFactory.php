<?php

namespace Database\Factories;

use App\Models\ProgrammeTemplate;
use App\Models\TemplatePhase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TemplatePhase>
 */
class TemplatePhaseFactory extends Factory
{
    protected $model = TemplatePhase::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'template_id' => ProgrammeTemplate::factory(),
            'phase_no' => 1,
            'name' => 'Planning',
            'window_start_days' => 90,
            'window_end_days' => 60,
            'day_band' => 'Mon–Fri',
        ];
    }
}
