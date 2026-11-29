<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brand_content_strategies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->text('positioning')->nullable();
            $table->json('primary_objectives')->nullable();
            $table->json('secondary_objectives')->nullable();
            $table->json('audience_segments')->nullable();
            $table->text('communication_style')->nullable();
            $table->json('marketing_channels')->nullable();
            $table->text('competitor_positioning')->nullable();
            $table->json('content_frequency')->nullable();
            $table->json('platform_priorities')->nullable();
            $table->boolean('use_percentage_allocation')->default(true);
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique('brand_id', 'bcs_brand_uniq');
            $table->index(['organization_id', 'brand_id'], 'bcs_org_brand_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_content_strategies');
    }
};
