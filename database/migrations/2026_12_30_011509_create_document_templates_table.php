<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('type', 30)->default('kgb');
            $table->unsignedSmallInteger('version');
            $table->string('original_name', 255);
            $table->string('stored_path', 255);
            $table->boolean('is_active')->default(true);
            $table->json('placeholders')->nullable(); // penanda yang ditemukan di template saat didaftarkan
            $table->timestamps();

            $table->unique(['name', 'version']);
            $table->index(['type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_templates');
    }
};
