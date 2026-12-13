<?php

namespace App\Models;

use Database\Factories\TemplateItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TemplateItem extends Model
{
    /** @use HasFactory<TemplateItemFactory> */
    use HasFactory;

    protected $fillable = [
        'template_id',
        'phase_id',
        'ref',
        'title',
        'area_key',
        'owner_role',
        'offset_days',
    ];

    protected function casts(): array
    {
        return [
            'offset_days' => 'integer',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ProgrammeTemplate::class, 'template_id');
    }

    public function phase(): BelongsTo
    {
        return $this->belongsTo(TemplatePhase::class, 'phase_id');
    }
}
