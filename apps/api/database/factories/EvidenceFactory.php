<?php

namespace Database\Factories;

use App\Models\Evidence;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Evidence>
 */
class EvidenceFactory extends Factory
{
    protected $model = Evidence::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'attachable_type' => Task::class,
            'attachable_id' => Task::factory(),
            'uploaded_by' => User::factory(),
            'file_name' => fake()->word().'.pdf',
            'storage_disk' => 'local',
            'storage_key' => 'evidence/'.fake()->uuid().'.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => fake()->numberBetween(1024, 512000),
            'sha256' => hash('sha256', fake()->uuid()),
            'note' => fake()->optional()->sentence(),
            'status' => Evidence::STATUS_PENDING,
            'verified_by' => null,
            'verified_at' => null,
            'return_reason' => null,
        ];
    }
}