<?php

namespace App\Models;

use Database\Factories\EvidenceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $attachable_type
 * @property int $attachable_id
 * @property int $uploaded_by
 * @property string $file_name
 * @property string $storage_disk
 * @property string $storage_key
 * @property string $mime_type
 * @property int $size_bytes
 * @property string $sha256
 * @property string|null $note
 * @property string $status
 * @property int|null $verified_by
 * @property Carbon|null $verified_at
 * @property string|null $return_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class Evidence extends Model
{
    /** @use HasFactory<EvidenceFactory> */
    use HasFactory, SoftDeletes;

    public const STATUS_PENDING = 'pending';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_RETURNED = 'returned';

    protected $table = 'evidence';

    protected $fillable = [
        'attachable_type',
        'attachable_id',
        'uploaded_by',
        'file_name',
        'storage_disk',
        'storage_key',
        'mime_type',
        'size_bytes',
        'sha256',
        'note',
        'status',
        'verified_by',
        'verified_at',
        'return_reason',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}