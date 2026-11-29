<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_tool_executions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('ai_conversation_id')->nullable()->constrained('ai_conversations')->nullOnDelete();
            $table->foreignId('ai_message_id')->nullable()->constrained('ai_messages')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('tool_name', 100);
            $table->json('arguments')->nullable();
            $table->json('result')->nullable();
            $table->string('status', 24)->default('success');
            $table->text('error_message')->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['organization_id', 'brand_id', 'tool_name'], 'ai_tool_exec_org_brand_tool_idx');
            $table->index(['ai_conversation_id', 'created_at'], 'ai_tool_exec_conv_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_tool_executions');
    }
};
