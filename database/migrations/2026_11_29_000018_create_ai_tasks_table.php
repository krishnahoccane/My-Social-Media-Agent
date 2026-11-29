<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('ai_conversation_id')->nullable()->constrained('ai_conversations')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('task_type', 64);
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status', 24)->default('pending');
            $table->string('priority', 24)->default('medium');
            $table->string('assigned_agent', 64)->default('marketing_manager');
            $table->json('execution_result')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'brand_id', 'status'], 'ai_tasks_org_brand_status_idx');
            $table->index(['status', 'priority'], 'ai_tasks_status_priority_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_tasks');
    }
};
