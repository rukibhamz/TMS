<?php

namespace Database\Factories;

use App\Models\Programme;
use App\Models\Risk;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Risk>
 */
class RiskFactory extends Factory
{
    protected $model = Risk::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'programme_id' => Programme::factory(),
            'title' => fake()->sentence(6),
            'area_key' => 'Operations',
            'rating' => Risk::RATING_AMBER,
            'owner_id' => null,
            'mitigation' => null,
            'deadline' => null,
            'trigger' => null,
            'escalation_route' => null,
            'status' => Risk::STATUS_OPEN,
        ];
    }
}
