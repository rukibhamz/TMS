<?php

namespace Database\Factories;

use App\Models\Programme;
use App\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    protected $model = Review::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'programme_id' => Programme::factory(),
            'review_type' => Review::TYPE_90,
            'due_date' => fake()->dateTimeBetween('+1 month', '+4 months'),
            'status' => Review::STATUS_SCHEDULED,
            'question' => 'What outcomes were sustained?',
        ];
    }
}
