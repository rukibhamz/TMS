<?php

namespace App\Models;

use Database\Factories\AppraisalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $cycle_id
 * @property int $user_id
 * @property int $appraiser_id
 * @property string $status
 * @property string|null $total_score
 * @property string|null $summary
 * @property Carbon|null $submitted_at
 * @property Carbon|null $acknowledged_at
 * @property Carbon|null $disputed_at
 * @property string|null $dispute_reason
 * @property Carbon|null $finalized_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class Appraisal extends Model
{
    /** @use HasFactory<AppraisalFactory> */
    use HasFactory, SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_ACKNOWLEDGED = 'acknowledged';

    public const STATUS_DISPUTED = 'disputed';

    public const STATUS_FINALIZED = 'finalized';

    protected $fillable = [
        'cycle_id',
        'user_id',
        'appraiser_id',
        'status',
        'total_score',
        'summary',
        'submitted_at',
        'acknowledged_at',
        'disputed_at',
        'dispute_reason',
        'finalized_at',
    ];

    protected function casts(): array
    {
        return [
            'total_score' => 'decimal:2',
            'submitted_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'disputed_at' => 'datetime',
            'finalized_at' => 'datetime',
        ];
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(AppraisalCycle::class, 'cycle_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function appraiser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'appraiser_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(AppraisalScore::class);
    }
}