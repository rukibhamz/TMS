<?php

namespace App\Models;

use Database\Factories\ChatToolCallFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatToolCall extends Model
{
    /** @use HasFactory<ChatToolCallFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    public const STATUS_OK = 'ok';

    public const STATUS_ERROR = 'error';

    protected $fillable = [
        'message_id',
        'tool_name',
        'arguments',
        'result_summary',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'arguments' => 'array',
            'result_summary' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(ChatMessage::class, 'message_id');
    }
}