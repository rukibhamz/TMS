<?php

namespace App\Models;

use Database\Factories\AppraisalCriterionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $cycle_id
 * @property string $name
 * @property string|null $description
 * @property string $weight
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class AppraisalCriterion extends Model
{
    /** @use HasFactory<AppraisalCriterionFactory> */
    use HasFactory;

    protected $fillable = [
        'cycle_id',
        'name',
        'description',
        'weight',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
        ];
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(AppraisalCycle::class, 'cycle_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(AppraisalScore::class, 'criterion_id');
    }
}