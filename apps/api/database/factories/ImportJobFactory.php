<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\ImportJob;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImportJob>
 */
class ImportJobFactory extends Factory
{
    protected $model = ImportJob::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'department_id' => Department::factory(),
            'created_by' => User::factory(),
            'source_type' => ImportJob::SOURCE_WORKBOOK,
            'file_name' => 'checklist.csv',
            'stored_path' => 'imports/checklist.csv',
            'mapping' => null,
            'status' => ImportJob::STATUS_UPLOADED,
            'report' => null,
        ];
    }
}
