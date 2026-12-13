<?php

namespace App\Models;

use Database\Factories\ScorecardMeasureFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $definition_id
 * @property string $name
 * @property string|null $weight
 * @property string|null $target
 * @property string $source_type
 * @property string|null $metric_key
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ScorecardMeasure extends Model
{
    /** @use HasFactory<ScorecardMeasureFactory> */
    use HasFactory;

    public const SOURCE_AUTO = 'auto';

    public const SOURCE_ENTERED = 'entered';

    public const SOURCE_ASSESSED = 'assessed';

    protected $fillable = [
        'definition_id',
        'name',
        'weight',
        'target',
        'source_type',
        'metric_key',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
            'target' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function definition(): BelongsTo
    {
        return $this->belongsTo(ScorecardDefinition::class, 'definition_id');
    }
}