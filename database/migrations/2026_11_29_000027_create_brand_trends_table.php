<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brand_trends', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('research_task_id')->nullable()->constrained('research_tasks')->nullOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('category', 48);
            $table->json('related_keywords')->nullable();
            $table->json('related_hashtags')->nullable();
            $table->string('industry', 120)->nullable();
            $table->json('source_references')->nullable();
            $table->timestamp('first_discovered_at')->useCurrent();
            $table->timestamp('last_verified_at')->nullable();
            $table->string('status', 32)->default('emerging');
            $table->decimal('relevance_score', 5, 2)->default(0);
            $table->decimal('confidence_score', 5, 2)->default(0);
            $table->decimal('opportunity_score', 5, 2)->default(0);
            $table->string('scoring_methodology', 255)->nullable();
            $table->text('ai_explanation')->nullable();
            $table->json('suggested_opportunities')->nullable();
            $table->boolean('is_saved')->default(false);
            $table->boolean('is_archived')->default(false);
            $table->boolean('is_irrelevant')->default(false);
            $table->text('internal_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'brand_id', 'status'], 'brand_trends_org_brand_status_idx');
            $table->index(['brand_id', 'category', 'is_archived'], 'brand_trends_brand_cat_arch_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_trends');
    }
};
