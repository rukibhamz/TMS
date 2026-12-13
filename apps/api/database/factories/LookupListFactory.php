<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\LookupList;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LookupList>
 */
class LookupListFactory extends Factory
{
    protected $model = LookupList::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'department_id' => Department::factory(),
            'list_key' => LookupList::KEY_AREAS,
            'options' => ['Operations', 'Marketing', 'Logistics'],
        ];
    }
}
