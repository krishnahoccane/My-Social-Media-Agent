<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_conversation_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_conversation_id')->constrained('ai_conversations')->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->text('summary');
            $table->unsignedInteger('messages_covered_count')->default(0);
            $table->unsignedBigInteger('last_message_id')->nullable();
            $table->timestamps();

            $table->index(['ai_conversation_id', 'created_at'], 'ai_conv_sum_conv_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_conversation_summaries');
    }
};
