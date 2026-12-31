<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('position_requirements', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('functional_position_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->string('old_position_name', 150)->nullable();
            $table->string('old_position_level', 100)->nullable();
            $table->string('new_position_name', 150);
            $table->string('new_position_level', 100)->nullable();
            $table->date('effective_tmt')->nullable();
            $table->string('sk_number', 100)->nullable();
            $table->date('sk_date')->nullable();
            $table->foreignId('sk_document_id')->nullable()->constrained('employee_documents')->restrictOnDelete();
            $table->foreignId('position_history_id')->nullable()->constrained('employee_position_histories')->restrictOnDelete();
            $table->string('status', 25)->default('direncanakan');
            $table->json('checklist');
            $table->json('status_log');
            $table->string('notes', 500)->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();
        });

        Schema::table('employee_career_events', function (Blueprint $table) {
            $table->foreign('functional_position_record_id')->references('id')->on('functional_position_records')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('employee_career_events', fn (Blueprint $table) => $table->dropForeign(['functional_position_record_id']));
        Schema::dropIfExists('functional_position_records');
        Schema::dropIfExists('position_requirements');
    }
};
