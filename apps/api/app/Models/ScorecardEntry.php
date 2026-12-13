<?php

namespace App\Models;

use Database\Factories\ScorecardEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $definition_id
 * @property Carbon $week_ending
 * @property array<string, mixed> $values
 * @property string $score
 * @property string|null $rag
 * @property bool $serious_failure
 * @property int $entered_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ScorecardEntry extends Model
{
    /** @use HasFactory<ScorecardEntryFactory> */
    use HasFactory;

    public const RAG_GREEN = 'green';

    public const RAG_AMBER = 'amber';

    public const RAG_RED = 'red';

    protected $fillable = [
        'user_id',
        'definition_id',
        'week_ending',
        'values',
        'score',
        'rag',
        'serious_failure',
        'entered_by',
    ];

    protected function casts(): array
    {
        return [
            'week_ending' => 'date',
            'values' => 'array',
            'score' => 'decimal:2',
            'serious_failure' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function definition(): BelongsTo
    {
        return $this->belongsTo(ScorecardDefinition::class, 'definition_id');
    }

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }
}