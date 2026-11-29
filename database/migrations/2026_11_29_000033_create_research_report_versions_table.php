<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('research_report_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('research_report_id')->constrained('research_reports')->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('research_task_id')->nullable()->constrained('research_tasks')->nullOnDelete();
            $table->unsignedInteger('version_number');
            $table->text('executive_summary');
            $table->json('key_findings')->nullable();
            $table->json('opportunities')->nullable();
            $table->json('sources')->nullable();
            $table->string('confidence_assessment', 120)->nullable();
            $table->timestamp('researched_at')->useCurrent();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('drive_file_id')->nullable();
            $table->timestamps();

            $table->unique(['research_report_id', 'version_number'], 'res_rep_ver_report_ver_uniq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('research_report_versions');
    }
};
