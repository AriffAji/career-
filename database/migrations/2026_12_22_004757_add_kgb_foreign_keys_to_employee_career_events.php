<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_career_events', function (Blueprint $table) {
            $table->foreign('kgb_record_id')->references('id')->on('kgb_records')->restrictOnDelete();
            $table->foreign('kgb_postponement_id')->references('id')->on('kgb_postponements')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('employee_career_events', function (Blueprint $table) {
            $table->dropForeign(['kgb_record_id']);
            $table->dropForeign(['kgb_postponement_id']);
        });
    }
};
