<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_studio_storyboards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('content_studio_project_id')->constrained('content_studio_projects')->cascadeOnDelete();
            $table->string('title');
            $table->text('opening_hook')->nullable();
            $table->text('full_script')->nullable();
            $table->string('music_direction', 255)->nullable();
            $table->string('cta', 255)->nullable();
            $table->text('thumbnail_concept')->nullable();
            $table->text('caption_suggestion')->nullable();
            $table->json('hashtags')->nullable();
            $table->timestamps();

            $table->unique('content_studio_project_id', 'css_project_uniq');
        });

        Schema::create('content_studio_storyboard_scenes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_studio_storyboard_id')->constrained('content_studio_storyboards', indexName: 'csss_storyboard_id_fk')->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('scene_number');
            $table->unsignedSmallInteger('duration_seconds')->default(5);
            $table->text('visual_description');
            $table->string('camera_direction', 255)->nullable();
            $table->text('voiceover')->nullable();
            $table->string('on_screen_text', 500)->nullable();
            $table->string('transition', 120)->nullable();
            $table->text('required_assets')->nullable();
            $table->foreignId('asset_id')->nullable()->constrained('content_studio_assets')->nullOnDelete();
            $table->timestamps();

            $table->index(['content_studio_storyboard_id', 'scene_number'], 'csss_sb_num_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_studio_storyboard_scenes');
        Schema::dropIfExists('content_studio_storyboards');
    }
};
