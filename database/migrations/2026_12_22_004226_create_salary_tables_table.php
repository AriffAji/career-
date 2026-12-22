<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salary_tables', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('version', 50);
            $table->string('regulation_reference', 200)->nullable();
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->string('source_file', 255)->nullable();
            $table->timestamps();

            $table->unique(['name', 'version']);
            $table->index(['effective_from', 'effective_to']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_tables');
    }
};
