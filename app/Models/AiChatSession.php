<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class AiChatSession extends Model
{
    protected $table = 'ai_chat_sessions';

    protected $fillable = [
        'user_id',
        'title',
        'model_used',
        'last_message_at',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'last_message_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(AiChatMessage::class, 'ai_chat_session_id')->orderBy('id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(AiChatMessage::class, 'ai_chat_session_id')->latestOfMany();
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public static function generateTitleFromPrompt(string $prompt): string
    {
        $cleaned = preg_replace('/\s+/', ' ', trim($prompt)) ?? '';
        if ($cleaned === '') {
            return 'Percakapan Baru';
        }

        return Str::limit($cleaned, 60, '...');
    }
}