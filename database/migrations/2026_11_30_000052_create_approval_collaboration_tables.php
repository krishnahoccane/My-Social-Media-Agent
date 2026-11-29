<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_submission_id')->constrained('approval_submissions')->cascadeOnDelete();
            $table->foreignId('approval_submission_snapshot_id')->nullable()->constrained('approval_submission_snapshots')->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('approval_comments')->nullOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('visibility', 24)->default('internal'); // internal | client_visible
            $table->string('element_type', 40)->default('general'); // general | caption | headline | cta | hashtags | image | carousel_slide | storyboard_scene | creative_brief
            $table->string('element_reference_id', 64)->nullable();
            $table->text('body');
            $table->foreignId('author_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_client_name', 120)->nullable();
            $table->string('author_client_email', 190)->nullable();
            $table->boolean('is_resolved')->default(false);
            $table->foreignId('resolved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['approval_submission_id', 'visibility', 'is_resolved'], 'acom_sub_vis_res_idx');
        });

        Schema::create('approval_comment_mentions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_comment_id')->constrained('approval_comments')->cascadeOnDelete();
            $table->foreignId('mentioned_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['approval_comment_id', 'mentioned_user_id'], 'acm_comment_user_uq');
        });

        Schema::create('approval_annotations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_submission_id')->constrained('approval_submissions')->cascadeOnDelete();
            $table->foreignId('approval_submission_snapshot_id')->nullable()->constrained('approval_submission_snapshots')->nullOnDelete();
            $table->foreignId('approval_comment_id')->nullable()->constrained('approval_comments')->nullOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('target_type', 32)->default('image'); // image | carousel_slide | storyboard_scene
            $table->string('target_reference_id', 64)->nullable();
            $table->decimal('x_percent', 6, 3)->nullable();
            $table->decimal('y_percent', 6, 3)->nullable();
            $table->decimal('width_percent', 6, 3)->nullable();
            $table->decimal('height_percent', 6, 3)->nullable();
            $table->text('note');
            $table->string('visibility', 24)->default('internal');
            $table->foreignId('author_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_client_name', 120)->nullable();
            $table->boolean('is_resolved')->default(false);
            $table->timestamps();

            $table->index(['approval_submission_id', 'target_type'], 'aann_sub_type_idx');
        });

        Schema::create('approval_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_submission_id')->constrained('approval_submissions')->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('action', 64);
            $table->text('description');
            $table->json('metadata')->nullable();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_label', 120)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['approval_submission_id', 'created_at'], 'aact_sub_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_activity_logs');
        Schema::dropIfExists('approval_annotations');
        Schema::dropIfExists('approval_comment_mentions');
        Schema::dropIfExists('approval_comments');
    }
};
