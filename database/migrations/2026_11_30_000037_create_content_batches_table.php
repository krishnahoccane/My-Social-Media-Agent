<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('batch_number');
            $table->string('publishing_period_key', 32);
            $table->string('timezone', 64)->default('UTC');
            $table->date('preparation_starts_at');
            $table->date('preparation_ends_at');
            $table->date('initial_approval_starts_at');
            $table->date('initial_approval_ends_at');
            $table->date('finalization_starts_at');
            $table->date('finalization_ends_at');
            $table->date('publishing_starts_at');
            $table->date('publishing_ends_at');
            $table->unsignedInteger('target_post_count')->default(10);
            $table->string('status', 32)->default('upcoming');
            $table->string('drive_folder_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['brand_id', 'publishing_period_key'], 'cb_brand_period_uniq');
            $table->index(['organization_id', 'brand_id', 'status'], 'cb_org_brand_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_batches');
    }
};
