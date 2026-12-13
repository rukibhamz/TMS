<?php

namespace App\Models;

use Database\Factories\KpiSnapshotFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $entity_type
 * @property int $entity_id
 * @property int $period_id
 * @property array<string, mixed> $metrics
 * @property string $score
 * @property Carbon $computed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class KpiSnapshot extends Model
{
    /** @use HasFactory<KpiSnapshotFactory> */
    use HasFactory;

    public const ENTITY_USER = 'user';

    public const ENTITY_DEPARTMENT = 'department';

    public const ENTITY_ORGANIZATION = 'organization';

    protected $fillable = [
        'entity_type',
        'entity_id',
        'period_id',
        'metrics',
        'score',
        'computed_at',
    ];

    protected function casts(): array
    {
        return [
            'entity_id' => 'integer',
            'metrics' => 'array',
            'score' => 'decimal:2',
            'computed_at' => 'datetime',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }
}