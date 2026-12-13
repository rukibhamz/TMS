<?php

namespace App\Models;

use Database\Factories\LookupListFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $department_id
 * @property string $list_key
 * @property array<int, string> $options
 */
class LookupList extends Model
{
    /** @use HasFactory<LookupListFactory> */
    use HasFactory;

    public const KEY_AREAS = 'areas';

    public const KEY_OWNER_ROLES = 'owner_roles';

    public const KEY_RISK_RATINGS = 'risk_ratings';

    public const KEY_RISK_STATUSES = 'risk_statuses';

    public const KEY_OUTCOME_TYPES = 'outcome_types';

    public const KEY_COMMITMENT_STATUSES = 'commitment_statuses';

    public const KEY_WAIVER_REASONS = 'waiver_reasons';

    protected $fillable = [
        'department_id',
        'list_key',
        'options',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
