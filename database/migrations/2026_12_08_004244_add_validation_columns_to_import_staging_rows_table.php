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
        Schema::table('import_staging_rows', function (Blueprint $table) {
            $table->json('normalized_data')->nullable()->after('raw_data');
            $table->json('changes')->nullable()->after('errors');
            $table->json('warnings')->nullable()->after('changes');
            $table->index(['import_batch_id', 'result']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('import_staging_rows', function (Blueprint $table) {
            $table->dropIndex(['import_batch_id', 'result']);
            $table->dropColumn(['normalized_data', 'changes', 'warnings']);
        });
    }
};
