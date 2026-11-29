<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_publishing_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('approval_submission_id')->constrained('approval_submissions')->restrictOnDelete();
            $table->foreignId('approval_submission_snapshot_id')->constrained('approval_submission_snapshots')->restrictOnDelete();
            $table->foreignId('content_calendar_entry_id')->nullable()->constrained('content_calendar_entries')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('idempotency_key', 128)->unique();
            $table->string('status', 40)->default('scheduled');
            $table->string('timezone', 64)->default('UTC');
            $table->timestamp('scheduled_at_utc');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'brand_id', 'status'], 'spj_org_brand_status_idx');
            $table->index(['status', 'scheduled_at_utc'], 'spj_status_sched_idx');
        });

        Schema::create('social_publishing_destinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('social_publishing_job_id')->constrained('social_publishing_jobs')->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('social_account_id')->constrained('social_accounts')->restrictOnDelete();
            $table->string('platform', 32);
            $table->string('idempotency_key', 128)->unique();
            $table->string('status', 40)->default('scheduled');
            $table->json('payload_json');
            $table->json('media_references')->nullable();
            $table->string('timezone', 64)->default('UTC');
            $table->timestamp('scheduled_at_utc');
            $table->string('remote_container_id', 190)->nullable();
            $table->string('platform_post_id', 190)->nullable();
            $table->string('platform_permalink', 500)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->unsignedSmallInteger('retry_count')->default(0);
            $table->string('last_error_category', 48)->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'brand_id', 'status'], 'spd_org_brand_status_idx');
            $table->index(['social_account_id', 'status'], 'spd_acc_status_idx');
            $table->index(['status', 'scheduled_at_utc'], 'spd_status_sched_idx');
        });

        Schema::create('social_publishing_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('social_publishing_destination_id')->constrained('social_publishing_destinations', indexName: 'spa_dest_id_fk')->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('attempt_number')->default(1);
            $table->string('correlation_id', 64);
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->string('status', 32); // succeeded | failed | uncertain | awaiting_processing
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->string('error_category', 48)->nullable();
            $table->string('retry_decision', 32)->nullable(); // retry | stop | manual_reconcile
            $table->json('sanitized_response')->nullable();
            $table->text('error_message')->nullable();

            $table->index(['social_publishing_destination_id', 'attempt_number'], 'spa_dest_num_idx');
        });

        Schema::create('social_publishing_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('social_publishing_destination_id')->constrained('social_publishing_destinations', indexName: 'spm_dest_id_fk')->cascadeOnDelete();
            $table->foreignId('content_studio_asset_id')->nullable()->constrained('content_studio_assets')->nullOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('drive_file_id', 190)->nullable();
            $table->string('temp_local_path', 500)->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size_bytes')->nullable();
            $table->string('remote_media_id', 190)->nullable();
            $table->string('status', 32)->default('pending'); // pending | prepared | uploaded | cleaned | failed
            $table->text('error_message')->nullable();
            $table->timestamps();
        });

        Schema::create('social_platform_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('platform', 32);
            $table->string('event_id', 190);
            $table->string('event_type', 100)->nullable();
            $table->string('platform_account_id', 190)->nullable();
            $table->json('payload_json')->nullable();
            $table->string('status', 32)->default('received'); // received | processed | ignored | failed
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['platform', 'event_id'], 'spwe_plat_event_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_platform_webhook_events');
        Schema::dropIfExists('social_publishing_media');
        Schema::dropIfExists('social_publishing_attempts');
        Schema::dropIfExists('social_publishing_destinations');
        Schema::dropIfExists('social_publishing_jobs');
    }
};
