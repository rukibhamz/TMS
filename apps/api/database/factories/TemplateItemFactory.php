<?php

namespace Database\Factories;

use App\Models\ProgrammeTemplate;
use App\Models\TemplateItem;
use App\Models\TemplatePhase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TemplateItem>
 */
class TemplateItemFactory extends Factory
{
    protected $model = TemplateItem::class;

    public function configure(): static
    {
        return $this->afterMaking(function (TemplateItem $item): void {
            if ($item->phase_id !== null) {
                return;
            }

            $templateId = $item->template_id instanceof ProgrammeTemplate
                ? $item->template_id->id
                : (int) $item->template_id;

            $item->phase_id = TemplatePhase::factory()->create([
                'template_id' => $templateId,
            ])->id;
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'template_id' => ProgrammeTemplate::factory(),
            'phase_id' => null,
            'ref' => strtoupper(fake()->bothify('EVT-###')),
            'title' => fake()->sentence(4),
            'area_key' => 'Operations',
            'owner_role' => 'staff',
            'offset_days' => fake()->numberBetween(-30, 30),
        ];
    }
}
