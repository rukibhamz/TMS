<?php

namespace App\Models;

use Database\Factories\ProgrammeTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProgrammeTemplate extends Model
{
    /** @use HasFactory<ProgrammeTemplateFactory> */
    use HasFactory, SoftDeletes;

    public const TYPE_EVENT = 'event';

    public const TYPE_CAMPAIGN = 'campaign';

    public const TYPE_PROJECT = 'project';

    public const TYPE_CYCLE = 'cycle';

    protected $fillable = [
        'department_id',
        'name',
        'type',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function phases(): HasMany
    {
        return $this->hasMany(TemplatePhase::class, 'template_id')->orderBy('phase_no');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TemplateItem::class, 'template_id');
    }

    public function programmes(): HasMany
    {
        return $this->hasMany(Programme::class, 'template_id');
    }
}
