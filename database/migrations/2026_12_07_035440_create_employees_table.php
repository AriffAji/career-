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
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->char('nip', 18)->unique();
            $table->string('full_name', 200)->index();
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->date('cpns_tmt')->nullable();
            $table->date('pns_tmt')->nullable()->index();
            $table->string('rank_name', 100)->nullable();
            $table->string('grade', 10)->nullable()->index();
            $table->date('rank_tmt')->nullable();
            $table->unsignedTinyInteger('service_years')->nullable();
            $table->unsignedTinyInteger('service_months')->nullable();
            $table->foreignId('organizational_unit_id')->nullable()
                ->constrained('organizational_units')->nullOnDelete();
            $table->foreignId('department_id')->nullable()
                ->constrained('departments')->nullOnDelete();
            $table->string('position_name', 150)->nullable();
            $table->string('position_level', 50)->nullable();
            $table->string('employment_status', 30)->default('aktif')->index();
            $table->date('retirement_date')->nullable();
            $table->string('source', 10)->default('manual'); // import | manual
            $table->unsignedBigInteger('last_import_batch_id')->nullable(); // FK menyusul
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
