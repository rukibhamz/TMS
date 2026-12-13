<?php

namespace App\Models;

use Database\Factories\TemplatePhaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TemplatePhase extends Model
{
    /** @use HasFactory<TemplatePhaseFactory> */
    use HasFactory;

    protected $fillable = [
        'template_id',
        'phase_no',
        'name',
        'window_start_days',
        'window_end_days',
        'day_band',
    ];

    protected function casts(): array
    {
        return [
            'phase_no' => 'integer',
            'window_start_days' => 'integer',
            'window_end_days' => 'integer',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ProgrammeTemplate::class, 'template_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TemplateItem::class, 'phase_id');
    }
}
