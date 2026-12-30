<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotion_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->date('planned_tmt');                     // TMT rencana, dicatat manual oleh administrator
            $table->date('effective_tmt')->nullable();       // TMT pangkat baru menurut SK (Hari 25)
            $table->string('status', 25)->default('direncanakan');

            // Snapshot pangkat saat rencana dibuat, dan pangkat tujuan (opsional sampai ada SK)
            $table->string('old_rank_name', 100)->nullable();
            $table->string('old_grade', 10)->nullable();
            $table->string('new_rank_name', 100)->nullable();
            $table->string('new_grade', 10)->nullable();

            $table->string('sk_number', 100)->nullable();
            $table->date('sk_date')->nullable();
            $table->foreignId('sk_document_id')->nullable()->constrained('employee_documents')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'planned_tmt']);
            $table->index('status');
            $table->index('planned_tmt');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_records');
    }
};
