<?php

namespace App\Models;

use Database\Factories\KpiConfigFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $scope
 * @property int|null $scope_id
 * @property int $period_id
 * @property array<string, mixed> $weights
 * @property Carbon $effective_from
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class KpiConfig extends Model
{
    /** @use HasFactory<KpiConfigFactory> */
    use HasFactory;

    public const SCOPE_ORGANIZATION = 'organization';

    public const SCOPE_DEPARTMENT = 'department';

    public const SCOPE_ROLE = 'role';

    protected $fillable = [
        'scope',
        'scope_id',
        'period_id',
        'weights',
        'effective_from',
    ];

    protected function casts(): array
    {
        return [
            'scope_id' => 'integer',
            'weights' => 'array',
            'effective_from' => 'date',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }
}