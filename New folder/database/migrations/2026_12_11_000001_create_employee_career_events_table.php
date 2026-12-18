<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_career_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->string('category', 30);          // cpns | pns | kgb | kgb_penundaan | pangkat | jabatan_fungsional | perpindahan_jabatan | mutasi | pendidikan | pensiun
            $table->date('event_date');
            $table->string('date_precision', 5)->default('day'); // day | year (mis. pendidikan hanya tahun)
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->json('detail')->nullable();      // pasangan label => nilai untuk tampilan detail
            $table->string('origin', 10)->default('system'); // system | manual
            $table->string('dedupe_key', 60)->nullable();    // untuk peristiwa tanpa tabel sumber (mis. cpns, pns)

            // Rujukan ke tabel sumber (maksimal satu terisi). FK kuat, bukan polymorphic.
            $table->foreignId('rank_history_id')->nullable()->constrained('employee_rank_histories')->restrictOnDelete();
            $table->foreignId('position_history_id')->nullable()->constrained('employee_position_histories')->restrictOnDelete();
            $table->foreignId('education_id')->nullable()->constrained('employee_educations')->restrictOnDelete();
            // Sumber dari modul yang belum ada: FK ditambahkan di migration modul masing-masing.
            $table->unsignedBigInteger('kgb_record_id')->nullable();
            $table->unsignedBigInteger('kgb_postponement_id')->nullable();
            $table->unsignedBigInteger('promotion_record_id')->nullable();
            $table->unsignedBigInteger('functional_position_record_id')->nullable();
            $table->unsignedBigInteger('retirement_record_id')->nullable();

            $table->timestamps();

            // Satu transaksi hanya muncul satu kali di timeline.
            $table->unique('rank_history_id');
            $table->unique('position_history_id');
            $table->unique('education_id');
            $table->unique('kgb_record_id');
            $table->unique('kgb_postponement_id');
            $table->unique('promotion_record_id');
            $table->unique('functional_position_record_id');
            $table->unique('retirement_record_id');
            $table->unique(['employee_id', 'dedupe_key']);

            $table->index(['employee_id', 'event_date']);
            $table->index(['employee_id', 'category']);
        });

        // Maksimal satu kolom sumber terisi. Hanya dipaksa di MySQL 8.0.16+ / MariaDB 10.2+.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE employee_career_events ADD CONSTRAINT career_events_single_source CHECK ('
                .'(rank_history_id IS NOT NULL) + (position_history_id IS NOT NULL) + (education_id IS NOT NULL)'
                .' + (kgb_record_id IS NOT NULL) + (kgb_postponement_id IS NOT NULL) + (promotion_record_id IS NOT NULL)'
                .' + (functional_position_record_id IS NOT NULL) + (retirement_record_id IS NOT NULL) <= 1)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_career_events');
    }
};
