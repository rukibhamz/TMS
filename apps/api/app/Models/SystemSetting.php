<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    public const GROUP_MICROSOFT_SSO = 'microsoft_sso';

    public const GROUP_LLM = 'llm';

    public const GROUP_RAG = 'rag';

    protected $fillable = [
        'group',
        'key',
        'value',
        'is_secret',
    ];

    protected function casts(): array
    {
        return [
            'is_secret' => 'boolean',
            'value' => 'encrypted',
        ];
    }
}
