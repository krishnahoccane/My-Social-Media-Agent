<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_model_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_provider_id')->constrained('ai_providers')->cascadeOnDelete();
            $table->string('model_name', 128);
            $table->string('display_name', 128);
            $table->unsignedInteger('max_context_tokens')->default(1000000);
            $table->unsignedInteger('max_output_tokens')->default(8192);
            $table->decimal('input_cost_per_1m', 10, 6)->nullable();
            $table->decimal('output_cost_per_1m', 10, 6)->nullable();
            $table->boolean('supports_function_calling')->default(true);
            $table->boolean('supports_streaming')->default(true);
            $table->boolean('supports_structured_json')->default(true);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['ai_provider_id', 'model_name'], 'ai_model_settings_provider_model_uniq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_model_settings');
    }
};
