<?php

namespace App\Models;

use Database\Factories\GoalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $level
 * @property int|null $parent_goal_id
 * @property int $period_id
 * @property int|null $department_id
 * @property int $owner_user_id
 * @property string $title
 * @property string|null $description
 * @property string|null $target_value
 * @property string|null $unit
 * @property string $current_value
 * @property string $weight
 * @property string $status
 * @property string|null $progress_override
 * @property string|null $progress_override_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class Goal extends Model
{
    /** @use HasFactory<GoalFactory> */
    use HasFactory, SoftDeletes;

    public const LEVEL_ORGANIZATION = 'organization';

    public const LEVEL_DEPARTMENT = 'department';

    public const LEVEL_INDIVIDUAL = 'individual';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'level',
        'parent_goal_id',
        'period_id',
        'department_id',
        'owner_user_id',
        'title',
        'description',
        'target_value',
        'unit',
        'current_value',
        'weight',
        'status',
        'progress_override',
        'progress_override_reason',
    ];

    protected function casts(): array
    {
        return [
            'target_value' => 'decimal:2',
            'current_value' => 'decimal:2',
            'weight' => 'decimal:4',
            'progress_override' => 'decimal:4',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_goal_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_goal_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function evidence(): MorphMany
    {
        return $this->morphMany(Evidence::class, 'attachable');
    }
}