<?php

namespace App\Models;

use Database\Factories\ImportJobFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportJob extends Model
{
    /** @use HasFactory<ImportJobFactory> */
    use HasFactory;

    public const SOURCE_WORKBOOK = 'workbook';

    public const SOURCE_PLANNER = 'planner';

    public const STATUS_UPLOADED = 'uploaded';

    public const STATUS_PREVIEWED = 'previewed';

    public const STATUS_COMMITTED = 'committed';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'department_id',
        'created_by',
        'source_type',
        'file_name',
        'stored_path',
        'mapping',
        'status',
        'report',
    ];

    protected function casts(): array
    {
        return [
            'mapping' => 'array',
            'report' => 'array',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
