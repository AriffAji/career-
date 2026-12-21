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
        Schema::create('employee_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->string('category', 30);
            $table->string('title', 200);
            $table->string('document_number', 100)->nullable();
            $table->date('document_date')->nullable();
            $table->text('description')->nullable();
            $table->string('original_name', 255);
            $table->string('stored_path', 255);   // nama acak, bukan nama asli
            $table->string('mime', 100);
            $table->unsignedBigInteger('size');    // byte
            $table->foreignId('replaced_by_id')->nullable()->constrained('employee_documents')->nullOnDelete();
            $table->timestamp('replaced_at')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'category']);
            $table->index('document_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_document');
    }
};
