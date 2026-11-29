<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_calendar_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('content_batch_id')->nullable()->constrained('content_batches')->nullOnDelete();
            $table->foreignId('content_pillar_id')->nullable()->constrained('content_pillars')->nullOnDelete();
            $table->foreignId('social_account_id')->nullable()->constrained('social_accounts')->nullOnDelete();
            $table->string('title');
            $table->text('content_idea')->nullable();
            $table->text('creative_brief')->nullable();
            $table->string('primary_objective', 64)->default('brand_awareness');
            $table->json('secondary_objectives')->nullable();
            $table->string('target_audience', 255)->nullable();
            $table->string('platform', 32);
            $table->string('content_format', 32)->default('single_image');
            $table->date('planned_publish_date');
            $table->string('planned_publish_time', 8)->default('09:00');
            $table->string('timezone', 64)->default('UTC');
            $table->timestamp('scheduled_at_utc')->nullable();
            $table->string('campaign_name', 255)->nullable();
            $table->json('research_reference_ids')->nullable();
            $table->text('hashtag_direction')->nullable();
            $table->string('cta_direction', 255)->nullable();
            $table->text('creative_requirements')->nullable();
            $table->text('strategic_reason')->nullable();
            $table->string('priority', 24)->default('medium');
            $table->string('planning_status', 32)->default('idea');
            $table->unsignedInteger('revision_number')->default(1);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'brand_id', 'planned_publish_date'], 'cce_org_brand_date_idx');
            $table->index(['brand_id', 'platform', 'planning_status'], 'cce_brand_plat_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_calendar_entries');
    }
};
