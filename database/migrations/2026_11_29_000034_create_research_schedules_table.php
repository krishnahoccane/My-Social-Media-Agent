<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('research_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_enabled')->default(false);
            $table->string('daily_research_time', 8)->default('06:00');
            $table->string('weekly_report_day', 16)->default('monday');
            $table->string('weekly_report_time', 8)->default('08:00');
            $table->json('research_categories')->nullable();
            $table->json('industry_keywords')->nullable();
            $table->string('geographic_scope', 120)->nullable();
            $table->boolean('notify_on_daily')->default(false);
            $table->boolean('notify_on_weekly')->default(true);
            $table->boolean('notify_on_competitor')->default(true);
            $table->boolean('notify_on_failure')->default(true);
            $table->timestamp('last_daily_run_at')->nullable();
            $table->timestamp('last_weekly_run_at')->nullable();
            $table->timestamps();

            $table->unique('brand_id', 'res_sched_brand_uniq');
            $table->index(['organization_id', 'is_enabled'], 'res_sched_org_enabled_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('research_schedules');
    }
};
