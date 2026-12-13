<?php

namespace Database\Factories;

use App\Models\ScorecardDefinition;
use App\Models\ScorecardEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScorecardEntry>
 */
class ScorecardEntryFactory extends Factory
{
    protected $model = ScorecardEntry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'definition_id' => ScorecardDefinition::factory(),
            'week_ending' => fake()->dateTimeBetween('-2 months', 'now')->format('Y-m-d'),
            'values' => [],
            'score' => 0,
            'rag' => ScorecardEntry::RAG_GREEN,
            'serious_failure' => false,
            'entered_by' => User::factory(),
        ];
    }
}