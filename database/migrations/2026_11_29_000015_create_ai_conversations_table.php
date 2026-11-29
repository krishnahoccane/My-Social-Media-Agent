<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ai_provider_id')->nullable()->constrained('ai_providers')->nullOnDelete();
            $table->string('title')->default('New Conversation');
            $table->string('model_name', 128)->nullable();
            $table->string('status', 32)->default('active');
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'brand_id', 'user_id'], 'ai_conv_org_brand_user_idx');
            $table->index(['organization_id', 'last_message_at'], 'ai_conv_org_last_msg_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_conversations');
    }
};
