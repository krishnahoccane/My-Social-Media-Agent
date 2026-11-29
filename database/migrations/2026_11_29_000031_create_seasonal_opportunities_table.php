<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seasonal_opportunities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('research_task_id')->nullable()->constrained('research_tasks')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_name');
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('country_or_region', 120)->nullable();
            $table->text('industry_relevance')->nullable();
            $table->decimal('relevance_score', 5, 2)->default(0);
            $table->unsignedSmallInteger('recommended_prep_days')->default(14);
            $table->text('marketing_opportunity');
            $table->json('supporting_sources')->nullable();
            $table->string('verification_status', 32)->default('unverified');
            $table->boolean('is_custom')->default(false);
            $table->boolean('is_recurring')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'brand_id', 'starts_on'], 'seas_opp_org_brand_start_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seasonal_opportunities');
    }
};
