<?php

namespace Database\Seeders;

use App\Models\WorkflowDefinition;
use Illuminate\Database\Seeder;

class WorkflowDefinitionSeeder extends Seeder
{
    public function run(): void
    {
        WorkflowDefinition::query()->updateOrCreate(
            ['key' => WorkflowDefinition::KEY_TASK_EXTENSION],
            [
                'name' => 'Task due date extension',
                'config' => [
                    'steps' => [
                        ['key' => 'hod'],
                    ],
                ],
            ],
        );

        WorkflowDefinition::query()->updateOrCreate(
            ['key' => WorkflowDefinition::KEY_FINANCE_REQUEST],
            [
                'name' => 'Finance request approval',
                'config' => [
                    'steps' => [
                        ['key' => 'hod'],
                        ['key' => 'finance', 'min_amount' => '1000.00'],
                    ],
                ],
            ],
        );
    }
}