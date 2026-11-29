<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_calendar_entry_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_calendar_entry_id')->constrained('content_calendar_entries', indexName: 'ccer_entry_id_fk')->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('revision_number');
            $table->json('snapshot');
            $table->string('change_summary', 255)->nullable();
            $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['content_calendar_entry_id', 'revision_number'], 'ccer_entry_rev_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_calendar_entry_revisions');
    }
};
