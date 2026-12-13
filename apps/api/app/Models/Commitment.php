<?php

namespace App\Models;

use Database\Factories\CommitmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $deadline
 */
class Commitment extends Model
{
    /** @use HasFactory<CommitmentFactory> */
    use HasFactory, SoftDeletes;

    public const STATUS_OPEN = 'open';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_WAIVED = 'waived';

    protected $fillable = [
        'programme_id',
        'outcome_type',
        'counterparty',
        'owner_id',
        'next_action',
        'deadline',
        'status',
        'pathway_stage',
        'proof_data',
        'proof_testimony',
        'proof_artefact',
        'proof_story',
        'system_record_ref',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
        ];
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
