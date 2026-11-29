<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_studio_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('content_studio_project_id')->nullable()->constrained('content_studio_projects')->nullOnDelete();
            $table->foreignId('parent_asset_id')->nullable()->constrained('content_studio_assets')->nullOnDelete();
            $table->string('asset_type', 32)->default('generated_image');
            $table->string('title');
            $table->text('prompt')->nullable();
            $table->text('negative_prompt')->nullable();
            $table->string('aspect_ratio', 16)->nullable();
            $table->string('dimensions', 32)->nullable();
            $table->string('mime_type', 120)->default('image/png');
            $table->unsignedBigInteger('file_size_bytes')->default(0);
            $table->string('drive_file_id', 255)->nullable();
            $table->string('drive_web_view_link', 500)->nullable();
            $table->string('drive_sync_status', 32)->default('pending');
            $table->string('temp_local_path', 500)->nullable();
            $table->string('status', 32)->default('ready');
            $table->string('provider_used', 64)->nullable();
            $table->string('model_used', 128)->nullable();
            $table->boolean('is_archived')->default(false);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'brand_id', 'is_archived'], 'csa_org_brand_arch_idx');
            $table->index(['content_studio_project_id', 'asset_type'], 'csa_proj_type_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_studio_assets');
    }
};
