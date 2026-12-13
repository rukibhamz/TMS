<?php

namespace Database\Factories;

use App\Models\KpiSnapshot;
use App\Models\Period;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KpiSnapshot>
 */
class KpiSnapshotFactory extends Factory
{
    protected $model = KpiSnapshot::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'entity_type' => User::class,
            'entity_id' => User::factory(),
            'period_id' => Period::factory(),
            'metrics' => [],
            'score' => 0,
            'computed_at' => now(),
        ];
    }
}