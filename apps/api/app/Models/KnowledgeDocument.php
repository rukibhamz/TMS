<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KnowledgeDocument extends Model
{
    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_UPLOAD = 'upload';

    public const STATUS_READY = 'ready';

    public const STATUS_INDEXING = 'indexing';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'title',
        'source_type',
        'body',
        'status',
        'chunk_count',
        'created_by',
        'indexed_at',
    ];

    protected function casts(): array
    {
        return [
            'indexed_at' => 'datetime',
            'chunk_count' => 'integer',
        ];
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(KnowledgeChunk::class, 'document_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
