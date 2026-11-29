<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('image_provider_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('provider_key', 64)->default('gemini_imagen');
            $table->string('name', 120);
            $table->text('api_key')->nullable();
            $table->string('default_model', 128);
            $table->json('supported_models')->nullable();
            $table->json('supported_aspect_ratios')->nullable();
            $table->unsignedTinyInteger('max_images_per_request')->default(4);
            $table->unsignedTinyInteger('max_file_size_mb')->default(10);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['organization_id', 'provider_key', 'is_active'], 'ips_org_key_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('image_provider_settings');
    }
};
