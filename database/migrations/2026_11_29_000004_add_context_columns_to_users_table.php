<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('current_organization_id')
                ->nullable()
                ->after('remember_token')
                ->constrained('organizations')
                ->nullOnDelete();
            $table->foreignId('current_brand_id')
                ->nullable()
                ->after('current_organization_id')
                ->constrained('brands')
                ->nullOnDelete();
            $table->string('theme_preference', 16)->default('light')->after('current_brand_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('current_brand_id');
            $table->dropConstrainedForeignId('current_organization_id');
            $table->dropColumn('theme_preference');
        });
    }
};
