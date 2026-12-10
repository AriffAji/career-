<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_position_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->string('position_name', 150);
            $table->string('position_level', 50)->nullable();
            $table->date('effective_tmt');
            $table->unsignedBigInteger('functional_position_record_id')->nullable(); // FK menyusul (Hari 26-27)
            $table->string('origin', 20)->default('impor'); // impor | manual | kenaikan_jabatan | koreksi
            $table->timestamps();

            $table->unique(['employee_id', 'effective_tmt']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_position_histories');
    }
};
