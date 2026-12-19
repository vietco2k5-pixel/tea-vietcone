<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_sessions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('title', 80);
            $t->json('criteria')->nullable();
            $t->timestamp('last_message_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'last_message_at']);
        });

        Schema::create('chat_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chat_session_id')->constrained()->cascadeOnDelete();
            $t->string('role', 16);
            $t->text('content');
            $t->string('mode', 16)->nullable();
            $t->string('intent', 24)->nullable();
            $t->json('criteria')->nullable();
            $t->json('suggested_variant_ids')->nullable();
            $t->json('knowledge_ids')->nullable();
            $t->unsignedInteger('latency_ms')->nullable();
            $t->boolean('guarded')->default(false);
            $t->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_sessions');
    }
};
