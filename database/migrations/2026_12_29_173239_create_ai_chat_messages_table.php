<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_chat_session_id')
                ->constrained('ai_chat_sessions')
                ->cascadeOnDelete();
            $table->enum('role', ['user', 'assistant']);
            $table->longText('content');
            $table->json('context_sources')->nullable();
            $table->unsignedInteger('response_time_ms')->nullable();
            $table->string('model_name', 80)->nullable();
            $table->enum('status', ['completed', 'failed'])->default('completed');
            $table->timestamps();

            $table->index(['ai_chat_session_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_chat_messages');
    }
};