<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_memories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_conversation_id')->nullable()->constrained('ai_conversations')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 48);
            $table->text('content');
            $table->decimal('confidence', 3, 2)->default(0.85);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'brand_id', 'is_active'], 'ai_mem_org_brand_active_idx');
            $table->index(['brand_id', 'category'], 'ai_mem_brand_cat_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_memories');
    }
};
