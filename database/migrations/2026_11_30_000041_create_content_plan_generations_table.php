<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_plan_generations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('content_batch_id')->nullable()->constrained('content_batches')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('prompt');
            $table->string('status', 24)->default('completed');
            $table->unsignedInteger('proposed_entries_count')->default(0);
            $table->unsignedInteger('accepted_entries_count')->default(0);
            $table->string('model_used', 128)->nullable();
            $table->json('raw_response')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'brand_id', 'created_at'], 'cpg_org_brand_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_plan_generations');
    }
};
