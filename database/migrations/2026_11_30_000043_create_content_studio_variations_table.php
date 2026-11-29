<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_studio_variations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('content_studio_project_id')->constrained('content_studio_projects')->cascadeOnDelete();
            $table->unsignedInteger('version_number')->default(1);
            $table->string('variation_type', 48)->default('medium_caption');
            $table->string('platform', 32);
            $table->string('language', 16)->default('en');
            $table->string('headline', 500)->nullable();
            $table->text('hook')->nullable();
            $table->text('primary_text');
            $table->text('supporting_text')->nullable();
            $table->string('cta', 255)->nullable();
            $table->json('hashtags')->nullable();
            $table->json('keywords')->nullable();
            $table->text('pinned_comment')->nullable();
            $table->string('thumbnail_title', 255)->nullable();
            $table->boolean('is_selected')->default(false);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['content_studio_project_id', 'version_number'], 'csv_proj_ver_idx');
            $table->index(['organization_id', 'brand_id'], 'csv_org_brand_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_studio_variations');
    }
};
