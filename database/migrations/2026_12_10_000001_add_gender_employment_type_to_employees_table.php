<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->char('gender', 1)->nullable()->after('birth_date');          // L | P
            $table->string('employment_type', 10)->nullable()->after('employment_status')->index(); // PNS | PPPK
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropIndex(['employment_type']);
            $table->dropColumn(['gender', 'employment_type']);
        });
    }
};
