<?php

namespace Database\Factories;

use App\Models\Commitment;
use App\Models\Programme;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Commitment>
 */
class CommitmentFactory extends Factory
{
    protected $model = Commitment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'programme_id' => Programme::factory(),
            'outcome_type' => 'attendance',
            'counterparty' => fake()->company(),
            'owner_id' => null,
            'next_action' => fake()->sentence(),
            'deadline' => fake()->dateTimeBetween('+1 week', '+2 months'),
            'status' => Commitment::STATUS_OPEN,
            'pathway_stage' => 'pledged',
        ];
    }
}
