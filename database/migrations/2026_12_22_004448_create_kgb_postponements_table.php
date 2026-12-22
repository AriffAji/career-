<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kgb_postponements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('kgb_record_id')->constrained('kgb_records')->restrictOnDelete();
            $table->foreignId('resulting_record_id')->nullable()->constrained('kgb_records')->restrictOnDelete();
            $table->date('original_tmt');                        // jadwal KGB awal
            $table->date('postponed_tmt');                       // TMT hasil penundaan
            $table->unsignedSmallInteger('duration_months')->nullable();
            $table->text('reason')->nullable();
            $table->string('decision_number', 100)->nullable();
            $table->date('decision_date')->nullable();           // terpisah dari postponed_tmt
            $table->foreignId('document_id')->nullable()->constrained('employee_documents')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('kgb_record_id');
            $table->index(['employee_id', 'postponed_tmt']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kgb_postponements');
    }
};
