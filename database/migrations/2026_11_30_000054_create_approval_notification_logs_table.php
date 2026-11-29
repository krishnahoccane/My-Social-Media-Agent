<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recipient_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recipient_address', 190)->nullable();
            $table->string('channel', 24); // in_app | email | whatsapp
            $table->string('notification_type', 64);
            $table->foreignId('approval_submission_id')->nullable()->constrained('approval_submissions')->nullOnDelete();
            $table->foreignId('content_batch_id')->nullable()->constrained('content_batches')->nullOnDelete();
            $table->date('local_date');
            $table->string('dedupe_key', 128)->unique();
            $table->string('status', 24)->default('sent'); // sent | failed | skipped
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'brand_id', 'notification_type', 'local_date'], 'anl_org_brand_type_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_notification_logs');
    }
};
