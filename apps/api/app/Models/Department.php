<?php

namespace App\Models;

use Database\Factories\DepartmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Department extends Model
{
    /** @use HasFactory<DepartmentFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'parent_id',
        'head_user_id',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function headUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'head_user_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function routineTemplates(): HasMany
    {
        return $this->hasMany(RoutineTemplate::class);
    }

    public function programmes(): HasMany
    {
        return $this->hasMany(Programme::class);
    }

    public function programmeTemplates(): HasMany
    {
        return $this->hasMany(ProgrammeTemplate::class);
    }

    public function lookupLists(): HasMany
    {
        return $this->hasMany(LookupList::class);
    }

    public function readinessTargets(): HasMany
    {
        return $this->hasMany(ReadinessTarget::class);
    }
}