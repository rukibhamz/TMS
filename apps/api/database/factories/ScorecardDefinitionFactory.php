<?php

namespace Database\Factories;

use App\Models\ScorecardDefinition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScorecardDefinition>
 */
class ScorecardDefinitionFactory extends Factory
{
    protected $model = ScorecardDefinition::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role' => 'staff',
            'scoring_style' => ScorecardDefinition::SCORING_WEIGHTED,
            'name' => fake()->words(3, true),
            'version' => 1,
            'active' => true,
        ];
    }
}