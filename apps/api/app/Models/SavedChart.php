<?php

namespace App\Models;

use Database\Factories\SavedChartFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $owner_id
 * @property string $title
 * @property array<string, mixed> $definition
 * @property int|null $dashboard_id
 */
class SavedChart extends Model
{
    /** @use HasFactory<SavedChartFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'owner_id',
        'title',
        'definition',
        'dashboard_id',
    ];

    protected function casts(): array
    {
        return [
            'definition' => 'array',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function dashboard(): BelongsTo
    {
        return $this->belongsTo(Dashboard::class);
    }
}