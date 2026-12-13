<?php

namespace Database\Factories;

use App\Models\ScorecardDefinition;
use App\Models\ScorecardMeasure;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScorecardMeasure>
 */
class ScorecardMeasureFactory extends Factory
{
    protected $model = ScorecardMeasure::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'definition_id' => ScorecardDefinition::factory(),
            'name' => fake()->words(2, true),
            'weight' => fake()->randomFloat(2, 0.1, 1),
            'target' => null,
            'source_type' => ScorecardMeasure::SOURCE_ENTERED,
            'metric_key' => null,
            'sort_order' => 0,
        ];
    }
}