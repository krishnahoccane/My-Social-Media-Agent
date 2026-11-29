<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('research_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('report_type', 48);
            $table->string('title');
            $table->string('status', 32)->default('published');
            $table->unsignedInteger('current_version')->default(1);
            $table->string('drive_file_id')->nullable();
            $table->string('drive_sync_status', 32)->default('not_synced');
            $table->timestamp('drive_synced_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'brand_id', 'report_type'], 'res_rep_org_brand_type_idx');
            $table->index(['brand_id', 'status'], 'res_rep_brand_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('research_reports');
    }
};
