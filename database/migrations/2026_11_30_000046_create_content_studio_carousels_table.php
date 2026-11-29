<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_studio_carousels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('content_studio_project_id')->constrained('content_studio_projects')->cascadeOnDelete();
            $table->string('title');
            $table->text('visual_direction')->nullable();
            $table->string('aspect_ratio', 16)->default('4:5');
            $table->timestamps();

            $table->unique('content_studio_project_id', 'csc_project_uniq');
        });

        Schema::create('content_studio_carousel_slides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_studio_carousel_id')->constrained('content_studio_carousels', indexName: 'cscs_carousel_id_fk')->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('slide_number');
            $table->string('headline', 255)->nullable();
            $table->text('body_copy')->nullable();
            $table->text('supporting_text')->nullable();
            $table->string('cta', 255)->nullable();
            $table->text('image_prompt')->nullable();
            $table->foreignId('asset_id')->nullable()->constrained('content_studio_assets')->nullOnDelete();
            $table->string('alt_text', 500)->nullable();
            $table->unsignedInteger('revision_number')->default(1);
            $table->json('previous_snapshot')->nullable();
            $table->timestamps();

            $table->index(['content_studio_carousel_id', 'slide_number'], 'cscs_carousel_num_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_studio_carousel_slides');
        Schema::dropIfExists('content_studio_carousels');
    }
};
