<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('research_findings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('research_task_id')->constrained('research_tasks')->cascadeOnDelete();
            $table->string('finding_type', 48)->default('fact');
            $table->string('title');
            $table->text('summary');
            $table->text('evidence_excerpt')->nullable();
            $table->decimal('confidence_score', 4, 2)->default(0.70);
            $table->decimal('relevance_score', 4, 2)->default(0.70);
            $table->boolean('is_ai_interpretation')->default(false);
            $table->json('citation_source_ids')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'brand_id', 'finding_type'], 'res_find_org_brand_type_idx');
            $table->index(['research_task_id'], 'res_find_task_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('research_findings');
    }
};
