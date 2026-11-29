<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('research_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ai_conversation_id')->nullable()->constrained('ai_conversations')->nullOnDelete();
            $table->string('task_type', 48);
            $table->string('title');
            $table->text('query')->nullable();
            $table->string('category', 64)->nullable();
            $table->string('status', 24)->default('pending');
            $table->string('provider_used', 64)->nullable();
            $table->unsignedInteger('source_count')->default(0);
            $table->text('result_summary')->nullable();
            $table->json('metadata')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'brand_id', 'status'], 'res_tasks_org_brand_status_idx');
            $table->index(['brand_id', 'task_type', 'created_at'], 'res_tasks_brand_type_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('research_tasks');
    }
};
