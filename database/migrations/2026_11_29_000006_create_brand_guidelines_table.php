<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brand_guidelines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('category', 48)->default('general');
            $table->string('title');
            $table->text('content');
            $table->json('do_rules')->nullable();
            $table->json('dont_rules')->nullable();
            $table->json('examples')->nullable();
            $table->unsignedSmallInteger('priority')->default(10);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['brand_id', 'category', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_guidelines');
    }
};
