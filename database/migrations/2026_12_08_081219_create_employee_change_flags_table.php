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
        Schema::create('employee_change_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('import_batch_id')->constrained('import_batches')->restrictOnDelete();
            $table->string('field_name', 50);
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->boolean('affects_calculation')->default(true);
            $table->string('status', 20)->default('menunggu'); // menunggu | ditinjau
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();

            $table->unique(['import_batch_id', 'employee_id', 'field_name'], 'change_flags_batch_employee_field_unique');
            $table->index(['employee_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_change_flags');
    }
};
