<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kgb_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('kgb_record_id')->constrained('kgb_records')->restrictOnDelete();
            $table->string('type', 20)->default('h3_bulan');
            $table->date('schedule_tmt');                        // jadwal yang diingatkan (snapshot)
            $table->date('notify_on');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('superseded_at')->nullable();      // terisi bila jadwal berubah; baris lama tetap disimpan
            $table->timestamps();

            // Satu pengingat per KGB, jenis, dan tanggal jadwal: mencegah notifikasi ganda.
            $table->unique(['kgb_record_id', 'type', 'schedule_tmt']);
            $table->index(['read_at', 'superseded_at']);
            $table->index('notify_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kgb_notifications');
    }
};
