<?php

namespace App\Models;

use Database\Factories\DashboardWidgetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $dashboard_id
 * @property string $type
 * @property string $metric_key
 * @property string|null $title
 * @property array<string, mixed>|null $config
 * @property int $sort_order
 */
class DashboardWidget extends Model
{
    /** @use HasFactory<DashboardWidgetFactory> */
    use HasFactory;

    public const TYPE_TILE = 'tile';

    public const TYPE_RAG_TABLE = 'rag_table';

    public const TYPE_CHART = 'chart';

    public const TYPE_DISCIPLINE_TABLE = 'discipline_table';

    protected $fillable = [
        'dashboard_id',
        'type',
        'metric_key',
        'title',
        'config',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'config' => 'array',
            'sort_order' => 'integer',
        ];
    }

    public function dashboard(): BelongsTo
    {
        return $this->belongsTo(Dashboard::class);
    }
}