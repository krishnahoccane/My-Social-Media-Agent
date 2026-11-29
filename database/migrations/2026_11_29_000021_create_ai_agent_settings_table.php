<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_agent_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('agent_key', 64)->default('marketing_manager');
            $table->text('system_instructions')->nullable();
            $table->decimal('temperature', 3, 2)->default(0.70);
            $table->unsignedSmallInteger('max_history_messages')->default(20);
            $table->unsignedSmallInteger('max_memories')->default(15);
            $table->boolean('require_confirmation_for_sensitive_actions')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['organization_id', 'brand_id', 'agent_key'], 'ai_agent_settings_org_brand_key_uniq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_agent_settings');
    }
};
