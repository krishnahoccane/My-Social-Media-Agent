<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_drive_folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('google_drive_connection_id')->constrained()->cascadeOnDelete();
            $table->string('drive_folder_id');
            $table->string('parent_drive_folder_id')->nullable();
            $table->string('name');
            $table->string('folder_type', 48);
            $table->string('web_view_link')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'brand_id', 'folder_type'], 'gdrive_folders_org_brand_type_idx');
            $table->index('drive_folder_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('google_drive_folders');
    }
};
