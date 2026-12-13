<?php

namespace App\Models;

use Database\Factories\ScheduleTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $role
 * @property int $day_of_week
 * @property string $start_time
 * @property string $end_time
 * @property string $activity
 * @property string|null $expected_output
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ScheduleTemplate extends Model
{
    /** @use HasFactory<ScheduleTemplateFactory> */
    use HasFactory;

    protected $fillable = [
        'role',
        'day_of_week',
        'start_time',
        'end_time',
        'activity',
        'expected_output',
    ];
}