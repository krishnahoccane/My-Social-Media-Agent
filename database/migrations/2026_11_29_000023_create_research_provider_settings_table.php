<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('research_provider_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('provider_key', 64)->default('gemini_grounded');
            $table->string('name', 120);
            $table->text('api_key')->nullable();
            $table->string('endpoint_url', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('rate_limit_per_hour')->default(60);
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'provider_key', 'is_active'], 'res_prov_org_key_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('research_provider_settings');
    }
};
