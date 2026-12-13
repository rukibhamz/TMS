<?php

namespace App\Models;

use Database\Factories\RiskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $deadline
 */
class Risk extends Model
{
    /** @use HasFactory<RiskFactory> */
    use HasFactory, SoftDeletes;

    public const RATING_RED = 'red';

    public const RATING_AMBER = 'amber';

    public const RATING_GREEN = 'green';

    public const STATUS_OPEN = 'open';

    public const STATUS_MITIGATING = 'mitigating';

    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'programme_id',
        'title',
        'area_key',
        'rating',
        'owner_id',
        'mitigation',
        'deadline',
        'trigger',
        'escalation_route',
        'status',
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

    public function isIncomplete(): bool
    {
        if (! in_array($this->rating, [self::RATING_RED, self::RATING_AMBER], true)) {
            return false;
        }

        return $this->owner_id === null
            || blank($this->mitigation)
            || $this->deadline === null
            || blank($this->trigger)
            || blank($this->escalation_route);
    }
}
