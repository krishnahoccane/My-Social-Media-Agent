<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_platform_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('platform', 32);
            $table->string('timezone', 64)->default('UTC');
            $table->json('preferred_days')->nullable();
            $table->json('preferred_times')->nullable();
            $table->unsignedTinyInteger('posts_per_week')->default(3);
            $table->unsignedTinyInteger('max_posts_per_day')->default(2);
            $table->unsignedSmallInteger('min_gap_hours')->default(4);
            $table->boolean('allow_weekends')->default(true);
            $table->json('preferred_formats')->nullable();
            $table->boolean('notify_batch_reminders')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['brand_id', 'platform'], 'cps_brand_plat_uniq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_platform_schedules');
    }
};
