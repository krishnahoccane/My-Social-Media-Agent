<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_pillars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('objective', 64)->default('brand_awareness');
            $table->string('target_audience', 255)->nullable();
            $table->json('preferred_platforms')->nullable();
            $table->json('recommended_formats')->nullable();
            $table->unsignedTinyInteger('target_percentage')->default(0);
            $table->unsignedSmallInteger('priority')->default(10);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'brand_id', 'is_active'], 'cp_org_brand_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_pillars');
    }
};
