<?php

namespace Database\Factories;

use App\Models\Appraisal;
use App\Models\AppraisalCycle;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appraisal>
 */
class AppraisalFactory extends Factory
{
    protected $model = Appraisal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cycle_id' => AppraisalCycle::factory(),
            'user_id' => User::factory(),
            'appraiser_id' => User::factory(),
            'status' => Appraisal::STATUS_DRAFT,
            'total_score' => null,
            'summary' => null,
            'submitted_at' => null,
            'acknowledged_at' => null,
            'disputed_at' => null,
            'dispute_reason' => null,
            'finalized_at' => null,
        ];
    }
}