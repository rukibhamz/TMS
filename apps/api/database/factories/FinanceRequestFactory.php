<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\FinanceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinanceRequest>
 */
class FinanceRequestFactory extends Factory
{
    protected $model = FinanceRequest::class;

    public function definition(): array
    {
        return [
            'requester_id' => User::factory(),
            'department_id' => Department::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->paragraph(),
            'amount' => number_format(fake()->randomFloat(2, 50, 5000), 2, '.', ''),
            'currency' => 'NGN',
            'category' => fake()->optional()->randomElement(['travel', 'supplies', 'events', 'other']),
            'status' => FinanceRequest::STATUS_DRAFT,
        ];
    }
}
