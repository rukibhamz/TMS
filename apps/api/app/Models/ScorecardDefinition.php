<?php

namespace App\Models;

use Database\Factories\ScorecardDefinitionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $role
 * @property string $scoring_style
 * @property string $name
 * @property int $version
 * @property bool $active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class ScorecardDefinition extends Model
{
    /** @use HasFactory<ScorecardDefinitionFactory> */
    use HasFactory, SoftDeletes;

    public const SCORING_WEIGHTED = 'weighted';

    public const SCORING_TARGET = 'target';

    protected $fillable = [
        'role',
        'scoring_style',
        'name',
        'version',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function measures(): HasMany
    {
        return $this->hasMany(ScorecardMeasure::class, 'definition_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(ScorecardEntry::class, 'definition_id');
    }
}