<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_review_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('approval_submission_id')->nullable()->constrained('approval_submissions')->cascadeOnDelete();
            $table->foreignId('content_batch_id')->nullable()->constrained('content_batches')->cascadeOnDelete();
            $table->string('client_name', 120);
            $table->string('client_email', 190);
            $table->string('token_hash', 64)->unique();
            $table->string('passcode_hash')->nullable();
            $table->boolean('can_comment')->default(true);
            $table->boolean('can_approve')->default(true);
            $table->string('status', 24)->default('active'); // active | revoked | expired
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('last_accessed_at')->nullable();
            $table->string('last_access_ip', 64)->nullable();
            $table->foreignId('invited_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['organization_id', 'brand_id', 'status'], 'cri_org_brand_status_idx');
            $table->index(['approval_submission_id', 'status'], 'cri_sub_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_review_invitations');
    }
};
