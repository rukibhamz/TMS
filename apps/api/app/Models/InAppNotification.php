<?php

namespace App\Models;

use Database\Factories\InAppNotificationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $type
 * @property array<string, mixed> $payload
 * @property Carbon|null $read_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class InAppNotification extends Model
{
    /** @use HasFactory<InAppNotificationFactory> */
    use HasFactory;

    protected $table = 'notifications';

    public const TYPE_TASK_DUE = 'task_due';

    public const TYPE_TASK_ASSIGNED = 'task_assigned';

    public const TYPE_TASK_OVERDUE = 'task_overdue';

    public const TYPE_EXTENSION_APPROVED = 'extension_approved';

    public const TYPE_EXTENSION_REJECTED = 'extension_rejected';

    public const TYPE_FINANCE_SUBMITTED = 'finance_submitted';

    public const TYPE_FINANCE_NEEDS_FINANCE = 'finance_needs_finance';

    public const TYPE_FINANCE_APPROVED = 'finance_approved';

    public const TYPE_FINANCE_REJECTED = 'finance_rejected';

    protected $fillable = [
        'user_id',
        'type',
        'payload',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
