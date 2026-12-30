<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_rank_histories', function (Blueprint $table) {
            $table->foreign('promotion_record_id')->references('id')->on('promotion_records')->restrictOnDelete();
        });
        Schema::table('employee_career_events', function (Blueprint $table) {
            $table->foreign('promotion_record_id')->references('id')->on('promotion_records')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('employee_rank_histories', function (Blueprint $table) {
            $table->dropForeign(['promotion_record_id']);
        });
        Schema::table('employee_career_events', function (Blueprint $table) {
            $table->dropForeign(['promotion_record_id']);
        });
    }
};
