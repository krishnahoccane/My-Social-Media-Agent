<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('approval_workflow_id')->constrained('approval_workflows')->restrictOnDelete();
            $table->foreignId('content_calendar_entry_id')->nullable()->constrained('content_calendar_entries')->nullOnDelete();
            $table->foreignId('content_studio_project_id')->nullable()->constrained('content_studio_projects')->nullOnDelete();
            $table->foreignId('content_batch_id')->nullable()->constrained('content_batches')->nullOnDelete();
            $table->unsignedInteger('submission_number')->default(1);
            $table->string('title', 255);
            $table->string('platform', 32);
            $table->string('content_format', 32);
            $table->string('status', 32)->default('submitted');
            $table->unsignedSmallInteger('current_stage_order')->default(1);
            $table->foreignId('submitted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('overdue_notified_at')->nullable();
            $table->text('submission_notes')->nullable();
            $table->foreignId('parent_submission_id')->nullable()->constrained('approval_submissions')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'brand_id', 'status'], 'asub_org_brand_status_idx');
            $table->index(['content_calendar_entry_id', 'status'], 'asub_entry_status_idx');
            $table->index(['content_studio_project_id', 'status'], 'asub_proj_status_idx');
            $table->index(['content_batch_id', 'status'], 'asub_batch_status_idx');
        });

        Schema::create('approval_submission_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_submission_id')->constrained('approval_submissions')->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version_number')->default(1);
            $table->string('title', 255);
            $table->string('platform', 32);
            $table->string('content_format', 32);
            $table->string('planned_publish_date', 32)->nullable();
            $table->string('headline', 255)->nullable();
            $table->text('hook')->nullable();
            $table->longText('caption')->nullable();
            $table->text('cta')->nullable();
            $table->json('hashtags')->nullable();
            $table->json('brief_snapshot')->nullable();
            $table->json('assets_snapshot')->nullable();
            $table->json('carousel_snapshot')->nullable();
            $table->json('storyboard_snapshot')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['approval_submission_id', 'version_number'], 'asnap_sub_ver_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_submission_snapshots');
        Schema::dropIfExists('approval_submissions');
    }
};
