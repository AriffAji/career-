<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kgb_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('previous_record_id')->nullable()->constrained('kgb_records')->restrictOnDelete();
            $table->string('basis_type', 20);                    // tmt_pns | kgb_sebelumnya | penundaan
            $table->unsignedTinyInteger('cycle_years')->default(2); // snapshot aturan saat dihitung
            $table->date('planned_tmt');                         // jadwal rencana
            $table->date('effective_tmt')->nullable();           // TMT efektif (realisasi)
            $table->string('status', 25)->default('upcoming');

            // Snapshot dasar perhitungan, supaya perubahan data induk tidak mengubah sejarah.
            $table->string('rank_name_used', 100)->nullable();
            $table->string('grade_used', 10)->nullable();
            $table->unsignedSmallInteger('service_years_used')->nullable();
            $table->unsignedTinyInteger('service_months_used')->nullable();
            $table->foreignId('salary_table_id')->nullable()->constrained('salary_tables')->restrictOnDelete();
            $table->decimal('old_salary', 15, 2)->nullable();
            $table->decimal('new_salary', 15, 2)->nullable();

            $table->string('sk_number', 100)->nullable();
            $table->date('sk_date')->nullable();
            $table->foreignId('sk_document_id')->nullable()->constrained('employee_documents')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'planned_tmt']);
            $table->index('planned_tmt');
            $table->index('effective_tmt');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kgb_records');
    }
};
