<?php

namespace Database\Factories;

use App\Models\KpiConfig;
use App\Models\Period;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KpiConfig>
 */
class KpiConfigFactory extends Factory
{
    protected $model = KpiConfig::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'scope' => KpiConfig::SCOPE_ORGANIZATION,
            'scope_id' => null,
            'period_id' => Period::factory(),
            'weights' => ['scorecard' => '0.60', 'appraisal' => '0.40'],
            'effective_from' => fake()->date(),
        ];
    }
}