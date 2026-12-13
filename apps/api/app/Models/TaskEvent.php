<?php

namespace App\Models;

use Database\Factories\TaskEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $task_id
 * @property int|null $actor_id
 * @property string $type
 * @property array<string, mixed>|null $old_value
 * @property array<string, mixed>|null $new_value
 * @property Carbon|null $created_at
 */
class TaskEvent extends Model
{
    /** @use HasFactory<TaskEventFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    public const TYPE_CREATED = 'created';

    public const TYPE_UPDATED = 'updated';

    public const TYPE_COMPLETED = 'completed';

    public const TYPE_DUE_DATE_CHANGED = 'due_date_changed';

    protected $fillable = [
        'task_id',
        'actor_id',
        'type',
        'old_value',
        'new_value',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'old_value' => 'array',
            'new_value' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}