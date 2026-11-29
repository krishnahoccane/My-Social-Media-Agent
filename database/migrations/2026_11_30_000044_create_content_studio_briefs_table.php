<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_studio_briefs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('content_studio_project_id')->constrained('content_studio_projects')->cascadeOnDelete();
            $table->string('project_title');
            $table->string('campaign', 255)->nullable();
            $table->string('objective', 120)->nullable();
            $table->string('target_audience', 255)->nullable();
            $table->text('key_message')->nullable();
            $table->text('creative_direction')->nullable();
            $table->string('visual_mood', 255)->nullable();
            $table->json('suggested_colors')->nullable();
            $table->text('image_composition')->nullable();
            $table->text('subject_setting')->nullable();
            $table->string('text_overlay', 500)->nullable();
            $table->string('cta', 255)->nullable();
            $table->string('output_dimensions', 64)->nullable();
            $table->text('asset_requirements')->nullable();
            $table->text('ai_generation_instructions')->nullable();
            $table->unsignedInteger('revision_number')->default(1);
            $table->timestamps();

            $table->unique('content_studio_project_id', 'csb_project_uniq');
        });

        Schema::create('content_studio_brief_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_studio_brief_id')->constrained('content_studio_briefs')->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('revision_number');
            $table->json('snapshot');
            $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['content_studio_brief_id', 'revision_number'], 'csbr_brief_rev_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_studio_brief_revisions');
        Schema::dropIfExists('content_studio_briefs');
    }
};
