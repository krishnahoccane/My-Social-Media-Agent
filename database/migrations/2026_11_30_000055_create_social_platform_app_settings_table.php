<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_platform_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('platform', 32)->unique();
            $table->string('display_name', 100);
            $table->text('client_id')->nullable();
            $table->text('client_secret')->nullable();
            $table->text('webhook_secret')->nullable();
            $table->string('api_version', 32)->nullable();
            $table->string('redirect_uri', 500)->nullable();
            $table->json('default_scopes')->nullable();
            $table->unsignedTinyInteger('max_retries')->default(3);
            $table->unsignedSmallInteger('max_media_size_mb')->default(50);
            $table->boolean('is_enabled')->default(false);
            $table->json('extra_config')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_platform_app_settings');
    }
};
