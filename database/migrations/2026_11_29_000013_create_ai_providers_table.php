<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_providers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('driver', 48)->default('gemini');
            $table->text('api_key')->nullable();
            $table->string('base_url')->nullable();
            $table->string('default_model', 128)->nullable();
            $table->unsignedSmallInteger('timeout_seconds')->default(60);
            $table->boolean('is_active')->default(true);
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'driver', 'is_active'], 'ai_providers_org_driver_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_providers');
    }
};
