<?php

namespace App\Models;

use Database\Factories\OutputTargetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $role
 * @property int $day_of_week
 * @property string $metric_key
 * @property string $target
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class OutputTarget extends Model
{
    /** @use HasFactory<OutputTargetFactory> */
    use HasFactory;

    protected $fillable = [
        'role',
        'day_of_week',
        'metric_key',
        'target',
    ];

    protected function casts(): array
    {
        return [
            'target' => 'decimal:2',
        ];
    }
}