<?php

namespace Database\Factories;

use App\Models\Appraisal;
use App\Models\AppraisalCriterion;
use App\Models\AppraisalScore;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AppraisalScore>
 */
class AppraisalScoreFactory extends Factory
{
    protected $model = AppraisalScore::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'appraisal_id' => Appraisal::factory(),
            'criterion_id' => AppraisalCriterion::factory(),
            'score' => fake()->randomFloat(1, 1, 5),
            'comment' => fake()->optional()->sentence(),
        ];
    }
}