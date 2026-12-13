<?php

namespace Database\Factories;

use App\Models\AppraisalCriterion;
use App\Models\AppraisalCycle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AppraisalCriterion>
 */
class AppraisalCriterionFactory extends Factory
{
    protected $model = AppraisalCriterion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cycle_id' => AppraisalCycle::factory(),
            'name' => fake()->words(2, true),
            'description' => fake()->optional()->sentence(),
            'weight' => 1,
        ];
    }
}