<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
       Schema::create('employee_rank_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->string('rank_name', 100)->nullable();
            $table->string('grade', 10);
            $table->date('effective_tmt');
            $table->unsignedBigInteger('promotion_record_id')->nullable(); // FK menyusul
            $table->string('origin', 20)->default('awal'); // awal|impor|kenaikan_pangkat|koreksi
            $table->timestamps();

            $table->index(['employee_id', 'effective_tmt']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_rank_histories');
    }
};
