<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('industry_research_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('research_task_id')->nullable()->constrained('research_tasks')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('research_question');
            $table->string('industry', 120)->nullable();
            $table->string('research_period', 64)->nullable();
            $table->text('executive_summary');
            $table->json('key_findings')->nullable();
            $table->json('opportunities')->nullable();
            $table->json('risks')->nullable();
            $table->json('sources')->nullable();
            $table->string('confidence_assessment', 120)->nullable();
            $table->timestamp('researched_at')->useCurrent();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'brand_id', 'researched_at'], 'ind_rep_org_brand_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('industry_research_reports');
    }
};
