<?php

namespace Database\Factories;

use App\Models\AppraisalCycle;
use App\Models\Period;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AppraisalCycle>
 */
class AppraisalCycleFactory extends Factory
{
    protected $model = AppraisalCycle::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'period_id' => Period::factory(),
            'name' => fake()->words(3, true),
            'status' => AppraisalCycle::STATUS_DRAFT,
            'opens_on' => null,
            'closes_on' => null,
        ];
    }
}