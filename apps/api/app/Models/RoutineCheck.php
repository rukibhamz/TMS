<?php

namespace App\Models;

use Database\Factories\RoutineCheckFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $template_id
 * @property int $user_id
 * @property Carbon|null $occurrence_on
 * @property string $status
 * @property int|null $done_by
 * @property Carbon|null $done_at
 * @property string|null $note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read RoutineTemplate|null $template
 * @property-read User|null $user
 */
class RoutineCheck extends Model
{
    /** @use HasFactory<RoutineCheckFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_DONE = 'done';

    public const STATUS_SKIPPED = 'skipped';

    public const STATUS_MISSED = 'missed';

    protected $fillable = [
        'template_id',
        'user_id',
        'occurrence_on',
        'status',
        'done_by',
        'done_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'occurrence_on' => 'date',
            'done_at' => 'datetime',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(RoutineTemplate::class, 'template_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function doneByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'done_by');
    }
}
