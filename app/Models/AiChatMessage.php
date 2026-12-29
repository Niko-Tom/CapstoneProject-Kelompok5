<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiChatMessage extends Model
{
    protected $table = 'ai_chat_messages';

    public const ROLE_USER = 'user';
    public const ROLE_ASSISTANT = 'assistant';

    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'ai_chat_session_id',
        'role',
        'content',
        'context_sources',
        'response_time_ms',
        'model_name',
        'status',
    ];

    protected $casts = [
        'ai_chat_session_id' => 'integer',
        'context_sources' => 'array',
        'response_time_ms' => 'integer',
    ];

    protected static function booted(): void
    {
        static::created(function (self $message): void {
            AiChatSession::whereKey($message->ai_chat_session_id)->update([
                'last_message_at' => now(),
            ]);
        });
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AiChatSession::class, 'ai_chat_session_id');
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('id');
    }

    public function getIsAssistantAttribute(): bool
    {
        return $this->role === self::ROLE_ASSISTANT;
    }

    public function getResponseTimeSecondsAttribute(): ?float
    {
        if ($this->response_time_ms === null) {
            return null;
        }

        return round($this->response_time_ms / 1000, 1);
    }
}