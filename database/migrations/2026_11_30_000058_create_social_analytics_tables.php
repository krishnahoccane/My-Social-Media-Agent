<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_analytics_syncs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('social_account_id')->constrained('social_accounts')->cascadeOnDelete();
            $table->string('platform', 32);
            $table->string('sync_type', 32)->default('incremental'); // initial | incremental | manual
            $table->string('status', 32)->default('running'); // running | completed | partial | failed
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->unsignedInteger('records_synced')->default(0);
            $table->json('warnings_json')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();

            $table->index(['social_account_id', 'status'], 'sas_acc_status_idx');
        });

        Schema::create('social_analytics_daily_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('social_account_id')->constrained('social_accounts')->cascadeOnDelete();
            $table->string('platform', 32);
            $table->date('metric_date');
            $table->string('metric_key', 64);
            $table->decimal('metric_value', 16, 4)->nullable();
            $table->string('availability_status', 32)->default('supported'); // supported | unsupported | unavailable
            $table->timestamp('retrieved_at');

            $table->unique(['social_account_id', 'metric_date', 'metric_key'], 'sads_acc_date_key_uq');
            $table->index(['brand_id', 'platform', 'metric_date'], 'sads_brand_plat_date_idx');
        });

        Schema::create('social_post_analytics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('social_account_id')->constrained('social_accounts')->cascadeOnDelete();
            $table->foreignId('social_publishing_destination_id')->nullable()->constrained('social_publishing_destinations')->nullOnDelete();
            $table->foreignId('content_calendar_entry_id')->nullable()->constrained('content_calendar_entries')->nullOnDelete();
            $table->string('platform', 32);
            $table->string('platform_post_id', 190);
            $table->string('campaign_name', 160)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('reach')->nullable();
            $table->unsignedBigInteger('impressions')->nullable();
            $table->unsignedBigInteger('views')->nullable();
            $table->unsignedBigInteger('engagements')->nullable();
            $table->unsignedBigInteger('likes')->nullable();
            $table->unsignedBigInteger('comments')->nullable();
            $table->unsignedBigInteger('shares')->nullable();
            $table->unsignedBigInteger('saves')->nullable();
            $table->unsignedBigInteger('clicks')->nullable();
            $table->unsignedBigInteger('video_views')->nullable();
            $table->unsignedBigInteger('watch_time_seconds')->nullable();
            $table->decimal('engagement_rate_by_reach', 8, 4)->nullable();
            $table->decimal('engagement_rate_by_impressions', 8, 4)->nullable();
            $table->string('calculation_version', 16)->default('v1');
            $table->json('unavailable_metrics')->nullable();
            $table->timestamp('retrieved_at');
            $table->timestamps();

            $table->unique(['social_account_id', 'platform_post_id'], 'spa_acc_post_uq');
            $table->index(['brand_id', 'platform', 'published_at'], 'spa_brand_plat_pub_idx');
        });

        Schema::create('social_audience_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('social_account_id')->constrained('social_accounts')->cascadeOnDelete();
            $table->string('platform', 32);
            $table->date('snapshot_date');
            $table->unsignedBigInteger('followers_count')->nullable();
            $table->integer('net_change')->nullable();
            $table->json('demographics_json')->nullable();
            $table->string('demographics_status', 64)->default('unavailable');
            $table->timestamp('retrieved_at');

            $table->unique(['social_account_id', 'snapshot_date'], 'saud_acc_date_uq');
        });

        Schema::create('social_analytics_insights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('period_type', 24)->default('weekly'); // weekly | monthly | custom
            $table->date('period_start');
            $table->date('period_end');
            $table->text('summary_text');
            $table->json('recommendations_json')->nullable();
            $table->json('data_limitations_json')->nullable();
            $table->boolean('is_advisory_only')->default(true);
            $table->foreignId('generated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['brand_id', 'period_start', 'period_end'], 'sai_brand_period_idx');
        });

        Schema::create('social_analytics_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->string('report_type', 32)->default('custom'); // weekly | monthly | campaign | platform | custom
            $table->date('period_start');
            $table->date('period_end');
            $table->json('filters_json')->nullable();
            $table->json('payload_json');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('social_analytics_report_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('frequency', 24)->default('weekly'); // weekly | monthly
            $table->json('recipients')->nullable();
            $table->json('channels')->nullable();
            $table->string('timezone', 64)->default('UTC');
            $table->boolean('is_enabled')->default(true);
            $table->date('last_sent_local_date')->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_analytics_report_schedules');
        Schema::dropIfExists('social_analytics_reports');
        Schema::dropIfExists('social_analytics_insights');
        Schema::dropIfExists('social_audience_snapshots');
        Schema::dropIfExists('social_post_analytics');
        Schema::dropIfExists('social_analytics_daily_snapshots');
        Schema::dropIfExists('social_analytics_syncs');
    }
};
