<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_conversation_id')->constrained('ai_conversations')->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('role', 24);
            $table->longText('content')->nullable();
            $table->json('structured_payload')->nullable();
            $table->json('tool_calls')->nullable();
            $table->json('tool_results')->nullable();
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->string('status', 24)->default('completed');
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['ai_conversation_id', 'created_at'], 'ai_msg_conv_created_idx');
            $table->index(['organization_id', 'brand_id'], 'ai_msg_org_brand_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_messages');
    }
};
