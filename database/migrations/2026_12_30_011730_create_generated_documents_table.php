<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('generated_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('kgb_record_id')->constrained('kgb_records')->restrictOnDelete();
            $table->foreignId('document_template_id')->constrained('document_templates')->restrictOnDelete();
            $table->string('stored_path', 255);        // nama acak, bukan nama asli
            $table->unsignedBigInteger('size');
            $table->json('values');                    // snapshot nilai yang diisikan
            $table->json('missing')->nullable();       // penanda yang dipakai template tetapi datanya kosong
            $table->timestamp('generated_at');
            $table->timestamps();

            $table->index(['kgb_record_id', 'generated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('generated_documents');
    }
};
