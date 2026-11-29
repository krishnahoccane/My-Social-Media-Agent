<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brand_competitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('website', 500)->nullable();
            $table->string('industry', 120)->nullable();
            $table->text('description')->nullable();
            $table->string('target_market', 255)->nullable();
            $table->json('social_profiles')->nullable();
            $table->string('category', 48)->default('direct');
            $table->text('notes')->nullable();
            $table->string('monitoring_status', 32)->default('active');
            $table->timestamp('last_researched_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'brand_id', 'monitoring_status'], 'brand_comp_org_brand_mon_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_competitors');
    }
};
