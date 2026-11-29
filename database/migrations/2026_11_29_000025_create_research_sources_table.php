<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('research_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('research_task_id')->nullable()->constrained('research_tasks')->nullOnDelete();
            $table->string('title');
            $table->string('canonical_url', 1000);
            $table->string('url_hash', 64);
            $table->string('domain', 255);
            $table->string('source_type', 48)->default('web');
            $table->string('publisher', 255)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('retrieved_at')->useCurrent();
            $table->text('excerpt')->nullable();
            $table->string('verification_status', 32)->default('unverified');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'brand_id', 'url_hash'], 'res_src_org_brand_hash_idx');
            $table->index(['research_task_id', 'verification_status'], 'res_src_task_verif_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('research_sources');
    }
};
