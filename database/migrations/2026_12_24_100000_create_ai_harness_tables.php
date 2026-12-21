<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kho tri thức RAG, đề xuất hành động của AI (HITL) và nhật ký công cụ. Chạy được trên TiDB/MySQL và SQLite. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kb_documents', function (Blueprint $t) {
            $t->id();
            $t->string('source_key', 100)->unique();
            $t->string('doc_type', 20)->index();
            $t->unsignedBigInteger('source_id')->nullable();
            $t->string('title', 200);
            $t->longText('content');
            $t->char('content_hash', 64);
            $t->json('meta')->nullable();
            $t->timestamps();
        });

        Schema::create('kb_chunks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kb_document_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('chunk_index');
            $t->string('heading', 200)->default('');
            $t->text('content');
            $t->text('context');
            $t->text('search_text');
            $t->char('content_hash', 64);
            $t->longText('embedding')->nullable();
            $t->string('embedding_model', 80)->nullable();
            $t->timestamps();
            $t->unique(['kb_document_id', 'chunk_index']);
        });

        Schema::create('ai_action_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('chat_session_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type', 30);
            $t->string('status', 30)->index();
            $t->json('payload');
            $t->json('preview')->nullable();
            $t->json('guardrail_reasons')->nullable();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->json('result')->nullable();
            $t->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('decided_at')->nullable();
            $t->string('decision_note', 500)->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'status']);
        });

        Schema::create('ai_tool_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chat_session_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('tool', 40)->index();
            $t->string('scope', 20);
            $t->json('arguments')->nullable();
            $t->string('status', 16);
            $t->string('result_summary', 500)->nullable();
            $t->unsignedInteger('latency_ms')->default(0);
            $t->timestamp('created_at')->nullable()->index();
        });

        Schema::table('chat_messages', function (Blueprint $t) {
            $t->json('metadata')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('chat_messages', fn (Blueprint $t) => $t->dropColumn('metadata'));
        Schema::dropIfExists('ai_tool_logs');
        Schema::dropIfExists('ai_action_requests');
        Schema::dropIfExists('kb_chunks');
        Schema::dropIfExists('kb_documents');
    }
};
