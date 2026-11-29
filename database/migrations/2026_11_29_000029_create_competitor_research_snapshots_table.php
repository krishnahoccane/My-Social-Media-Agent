<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competitor_research_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_competitor_id')->constrained('brand_competitors')->cascadeOnDelete();
            $table->foreignId('research_task_id')->nullable()->constrained('research_tasks')->nullOnDelete();
            $table->text('executive_summary');
            $table->text('competitor_overview')->nullable();
            $table->json('recent_activities')->nullable();
            $table->text('content_strategy_observations')->nullable();
            $table->text('positioning_analysis')->nullable();
            $table->json('strengths')->nullable();
            $table->json('weaknesses')->nullable();
            $table->json('opportunities_for_brand')->nullable();
            $table->json('potential_threats')->nullable();
            $table->json('sources')->nullable();
            $table->timestamp('researched_at')->useCurrent();
            $table->timestamps();

            $table->index(['brand_competitor_id', 'researched_at'], 'comp_snap_comp_date_idx');
            $table->index(['organization_id', 'brand_id'], 'comp_snap_org_brand_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competitor_research_snapshots');
    }
};
