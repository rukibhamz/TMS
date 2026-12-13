<?php

namespace App\Models;

use Database\Factories\AppraisalScoreFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $appraisal_id
 * @property int $criterion_id
 * @property string $score
 * @property string|null $comment
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class AppraisalScore extends Model
{
    /** @use HasFactory<AppraisalScoreFactory> */
    use HasFactory;

    protected $fillable = [
        'appraisal_id',
        'criterion_id',
        'score',
        'comment',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:1',
        ];
    }

    public function appraisal(): BelongsTo
    {
        return $this->belongsTo(Appraisal::class);
    }

    public function criterion(): BelongsTo
    {
        return $this->belongsTo(AppraisalCriterion::class, 'criterion_id');
    }
}