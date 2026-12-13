<?php

namespace App\Models;

use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $goal_id
 * @property int|null $programme_id
 * @property int|null $template_item_id
 * @property string|null $ref
 * @property int|null $phase_id
 * @property string|null $area_key
 * @property string|null $owner_role
 * @property int|null $bucket_id
 * @property int|null $assignee_id
 * @property int $created_by
 * @property string $title
 * @property string|null $description
 * @property string $priority
 * @property string $status
 * @property Carbon|null $start_date
 * @property Carbon $baseline_due_date
 * @property Carbon $due_date
 * @property Carbon|null $completed_at
 * @property string|null $estimated_hours
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory, SoftDeletes;

    public const STATUS_NOT_STARTED = 'not_started';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_BLOCKED = 'blocked';

    public const STATUS_DONE = 'done';

    public const STATUS_TO_VERIFY = 'to_verify';

    public const STATUS_N_A = 'n_a';

    public const PRIORITY_LOW = 'low';

    public const PRIORITY_MEDIUM = 'medium';

    public const PRIORITY_HIGH = 'high';

    protected $fillable = [
        'goal_id',
        'programme_id',
        'template_item_id',
        'ref',
        'phase_id',
        'area_key',
        'owner_role',
        'bucket_id',
        'assignee_id',
        'created_by',
        'title',
        'description',
        'priority',
        'status',
        'start_date',
        'baseline_due_date',
        'due_date',
        'completed_at',
        'estimated_hours',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'baseline_due_date' => 'date',
            'due_date' => 'date',
            'completed_at' => 'datetime',
            'estimated_hours' => 'decimal:2',
        ];
    }

    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    public function templateItem(): BelongsTo
    {
        return $this->belongsTo(TemplateItem::class, 'template_item_id');
    }

    public function phase(): BelongsTo
    {
        return $this->belongsTo(TemplatePhase::class, 'phase_id');
    }

    public function bucket(): BelongsTo
    {
        return $this->belongsTo(TaskBucket::class, 'bucket_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function scheduleItems(): HasMany
    {
        return $this->hasMany(ScheduleItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(TaskEvent::class);
    }

    public function extensionRequests(): HasMany
    {
        return $this->hasMany(ExtensionRequest::class);
    }

    public function evidence(): MorphMany
    {
        return $this->morphMany(Evidence::class, 'attachable');
    }

    public function isComplete(): bool
    {
        return $this->status === self::STATUS_DONE;
    }

    public function countsTowardReadiness(): bool
    {
        return $this->status !== self::STATUS_N_A;
    }
}