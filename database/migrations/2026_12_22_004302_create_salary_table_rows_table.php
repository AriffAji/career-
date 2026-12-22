<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salary_table_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salary_table_id')->constrained('salary_tables')->restrictOnDelete();
            $table->string('grade', 10);
            $table->unsignedSmallInteger('service_years');
            $table->decimal('amount', 15, 2);
            $table->timestamps();

            $table->unique(['salary_table_id', 'grade', 'service_years']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_table_rows');
    }
};
