<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retirement_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->date('effective_tmt')->nullable();
            $table->string('sk_number', 100)->nullable();
            $table->date('sk_date')->nullable();
            $table->foreignId('sk_document_id')->nullable()->constrained('employee_documents')->restrictOnDelete();
            $table->string('status', 25)->default('direncanakan');
            $table->json('checklist');
            $table->json('status_log');
            $table->string('notes', 500)->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();
        });

        Schema::table('employee_career_events', function (Blueprint $table) {
            $table->foreign('retirement_record_id')->references('id')->on('retirement_records')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('employee_career_events', fn (Blueprint $table) => $table->dropForeign(['retirement_record_id']));
        Schema::dropIfExists('retirement_records');
    }
};
