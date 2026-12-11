<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->string('level', 10);                       // SMA, D3, D4, S1, S2, S3, ...
            $table->string('study_program', 150)->nullable();  // program studi / nama sekolah
            $table->unsignedSmallInteger('graduation_year')->nullable();
            $table->string('origin', 20)->default('impor');    // impor | manual
            $table->timestamps();

            $table->index(['employee_id', 'level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_educations');
    }
};
