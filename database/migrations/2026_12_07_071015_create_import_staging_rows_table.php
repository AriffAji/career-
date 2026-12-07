<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    Schema::create('import_staging_rows', function (Blueprint $table) {
        $table->id();
        $table->foreignId('import_batch_id')->constrained('import_batches')->cascadeOnDelete();
        $table->unsignedInteger('row_number');
        $table->json('raw_data');
        $table->char('nip', 18)->nullable()->index();
        $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
        $table->string('result', 20)->default('belum');
        $table->json('errors')->nullable();
        $table->timestamps();

        $table->unique(['import_batch_id', 'row_number']);
    });
}

public function down(): void
{
    Schema::dropIfExists('import_staging_rows');
}
};
