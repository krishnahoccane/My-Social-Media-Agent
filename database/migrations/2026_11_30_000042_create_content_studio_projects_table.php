<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_studio_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('content_calendar_entry_id')->nullable()->constrained('content_calendar_entries')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('topic')->nullable();
            $table->string('platform', 32);
            $table->string('content_format', 32)->default('single_image');
            $table->string('objective', 64)->default('brand_awareness');
            $table->string('target_audience', 255)->nullable();
            $table->string('status', 32)->default('draft');
            $table->unsignedInteger('current_version')->default(1);
            $table->unsignedBigInteger('selected_variation_id')->nullable();
            $table->unsignedBigInteger('primary_asset_id')->nullable();
            $table->unsignedBigInteger('thumbnail_asset_id')->nullable();
            $table->timestamp('attached_to_calendar_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'brand_id', 'status'], 'csp_org_brand_status_idx');
            $table->index(['content_calendar_entry_id'], 'csp_cal_entry_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_studio_projects');
    }
};
