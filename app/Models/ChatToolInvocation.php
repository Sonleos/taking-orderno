<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatToolInvocation extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'chat_session_id',
        'tool_name',
        'arguments_hash',
        'succeeded',
        'error',
        'duration_ms',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'succeeded' => 'boolean',
            'duration_ms' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function chatSession(): BelongsTo
    {
        return $this->belongsTo(ChatSession::class);
    }
}
