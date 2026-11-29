<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('logo_path')->nullable();
            $table->string('website')->nullable();
            $table->string('industry')->nullable();
            $table->text('description')->nullable();
            $table->string('timezone', 64)->default('UTC');
            $table->text('business_overview')->nullable();
            $table->text('target_audience')->nullable();
            $table->text('brand_personality')->nullable();
            $table->text('communication_tone')->nullable();
            $table->text('marketing_objectives')->nullable();
            $table->json('preferred_languages')->nullable();
            $table->json('content_preferences')->nullable();
            $table->json('restricted_topics')->nullable();
            $table->text('custom_ai_instructions')->nullable();
            $table->json('settings')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'slug']);
            $table->index(['organization_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brands');
    }
};
