<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_workflows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name', 160);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->boolean('allow_self_approval')->default(false);
            $table->boolean('requires_client_approval')->default(false);
            $table->string('revision_behavior', 40)->default('restart_current_stage');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'brand_id', 'is_active'], 'aw_org_brand_active_idx');
        });

        Schema::create('approval_workflow_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_workflow_id')->constrained('approval_workflows')->cascadeOnDelete();
            $table->unsignedSmallInteger('stage_order')->default(1);
            $table->string('name', 120);
            $table->string('execution_mode', 24)->default('sequential'); // sequential | parallel
            $table->string('approval_rule', 24)->default('all'); // all | any_one
            $table->string('batch_window', 32)->nullable(); // initial_approval | finalization
            $table->unsignedSmallInteger('deadline_hours')->nullable();
            $table->boolean('is_client_stage')->default(false);
            $table->json('assigned_roles')->nullable();
            $table->json('assigned_user_ids')->nullable();
            $table->timestamps();

            $table->unique(['approval_workflow_id', 'stage_order'], 'aws_wf_order_uq');
        });

        Schema::create('approval_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->json('required_fields_by_format')->nullable();
            $table->boolean('invalidate_approval_on_edit')->default(true);
            $table->string('reminder_time', 8)->default('10:00');
            $table->string('reminder_frequency', 24)->default('daily');
            $table->unsignedSmallInteger('deadline_warning_hours')->default(24);
            $table->json('enabled_channels')->nullable(); // ['in_app', 'email', 'whatsapp']
            $table->json('reminder_roles')->nullable();
            $table->string('whatsapp_recipient', 64)->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'brand_id'], 'aset_org_brand_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_settings');
        Schema::dropIfExists('approval_workflow_stages');
        Schema::dropIfExists('approval_workflows');
    }
};
