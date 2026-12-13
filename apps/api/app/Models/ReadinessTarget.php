<?php

namespace App\Models;

use Database\Factories\ReadinessTargetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReadinessTarget extends Model
{
    /** @use HasFactory<ReadinessTargetFactory> */
    use HasFactory;

    protected $fillable = [
        'department_id',
        'days_to_go_max',
        'target',
    ];

    protected function casts(): array
    {
        return [
            'days_to_go_max' => 'integer',
            'target' => 'decimal:2',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
