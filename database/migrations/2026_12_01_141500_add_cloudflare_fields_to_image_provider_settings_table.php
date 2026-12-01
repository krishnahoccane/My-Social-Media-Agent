<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('image_provider_settings', function (Blueprint $table): void {
            $table->string('cloudflare_account_id')->nullable()->after('api_key');
            $table->text('cloudflare_api_token')->nullable()->after('cloudflare_account_id');
        });
    }

    public function down(): void
    {
        Schema::table('image_provider_settings', function (Blueprint $table): void {
            $table->dropColumn(['cloudflare_account_id', 'cloudflare_api_token']);
        });
    }
};
