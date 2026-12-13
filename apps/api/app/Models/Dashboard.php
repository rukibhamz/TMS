<?php

namespace App\Models;

use Database\Factories\DashboardFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int|null $department_id
 * @property string $name
 * @property array<string, mixed>|null $layout
 * @property string $type
 * @property int|null $owner_user_id
 */
class Dashboard extends Model
{
    /** @use HasFactory<DashboardFactory> */
    use HasFactory, SoftDeletes;

    public const TYPE_OPERATIONAL = 'operational';

    public const TYPE_CHART = 'chart';

    protected $fillable = [
        'department_id',
        'name',
        'layout',
        'type',
        'owner_user_id',
    ];

    protected function casts(): array
    {
        return [
            'layout' => 'array',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function widgets(): HasMany
    {
        return $this->hasMany(DashboardWidget::class)->orderBy('sort_order');
    }

    public function savedCharts(): HasMany
    {
        return $this->hasMany(SavedChart::class);
    }
}