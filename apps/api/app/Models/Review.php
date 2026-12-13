<?php

namespace App\Models;

use Database\Factories\ReviewFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $due_date
 * @property Carbon|null $held_on
 */
class Review extends Model
{
    /** @use HasFactory<ReviewFactory> */
    use HasFactory, SoftDeletes;

    public const TYPE_90 = 90;

    public const TYPE_180 = 180;

    public const TYPE_365 = 365;

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_HELD = 'held';

    public const STATUS_WAIVED = 'waived';

    protected $fillable = [
        'programme_id',
        'review_type',
        'due_date',
        'status',
        'decision',
        'held_on',
        'question',
        'outcome_summary',
        'proof_link',
    ];

    protected function casts(): array
    {
        return [
            'review_type' => 'integer',
            'due_date' => 'date',
            'held_on' => 'date',
        ];
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }
}
