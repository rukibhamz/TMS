<?php

namespace App\Models;

use Database\Factories\ActivityReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $generated_by
 * @property string $range_type
 * @property Carbon $period_start
 * @property Carbon $period_end
 * @property array<string, mixed> $summary
 * @property Carbon $generated_at
 */
class ActivityReport extends Model
{
    /** @use HasFactory<ActivityReportFactory> */
    use HasFactory;

    public const RANGE_DAILY = 'daily';

    public const RANGE_WEEKLY = 'weekly';

    public const RANGE_MONTHLY = 'monthly';

    protected $fillable = [
        'user_id',
        'generated_by',
        'range_type',
        'period_start',
        'period_end',
        'summary',
        'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'summary' => 'array',
            'generated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
