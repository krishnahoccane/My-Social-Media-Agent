<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_submission_id')->constrained('approval_submissions')->cascadeOnDelete();
            $table->foreignId('approval_workflow_stage_id')->nullable()->constrained('approval_workflow_stages')->nullOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('stage_order')->default(1);
            $table->string('stage_name', 120);
            $table->string('execution_mode', 24)->default('sequential');
            $table->string('approval_rule', 24)->default('all');
            $table->boolean('is_client_stage')->default(false);
            $table->foreignId('reviewer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reviewer_role', 32)->nullable();
            $table->string('status', 32)->default('pending'); // pending | active | completed | skipped
            $table->timestamp('due_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['approval_submission_id', 'stage_order', 'status'], 'aass_sub_stage_status_idx');
            $table->index(['reviewer_user_id', 'status'], 'aass_rev_status_idx');
        });

        Schema::create('approval_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_submission_id')->constrained('approval_submissions')->cascadeOnDelete();
            $table->foreignId('approval_submission_snapshot_id')->constrained('approval_submission_snapshots')->cascadeOnDelete();
            $table->foreignId('approval_assignment_id')->nullable()->constrained('approval_assignments')->nullOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('stage_order')->default(1);
            $table->string('decision', 32); // approved | revision_requested | rejected
            $table->text('comment')->nullable();
            $table->foreignId('decided_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decided_by_client_name', 120)->nullable();
            $table->string('decided_by_client_email', 190)->nullable();
            $table->string('decision_source', 24)->default('internal'); // internal | client_portal
            $table->timestamp('decided_at')->useCurrent();

            $table->index(['approval_submission_id', 'stage_order'], 'adec_sub_stage_idx');
            $table->unique(['approval_assignment_id', 'approval_submission_snapshot_id'], 'adec_assign_snap_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_decisions');
        Schema::dropIfExists('approval_assignments');
    }
};
