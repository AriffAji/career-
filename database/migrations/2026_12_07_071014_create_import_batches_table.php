<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{public function up(): void
{
    Schema::create('import_batches', function (Blueprint $table) {
        $table->id();
        $table->string('file_name', 255);
        $table->string('stored_path', 255);
        $table->char('file_hash', 64)->index();
        $table->unsignedSmallInteger('header_row')->default(1);
        $table->json('column_mapping')->nullable();
        $table->string('status', 20)->default('preview')->index();
        $table->unsignedInteger('total_rows')->default(0);
        $table->unsignedInteger('new_rows')->default(0);
        $table->unsignedInteger('changed_rows')->default(0);
        $table->unsignedInteger('unchanged_rows')->default(0);
        $table->unsignedInteger('error_rows')->default(0);
        $table->dateTime('synced_at')->nullable();
        $table->timestamps();
    });

    // Melengkapi kolom rujukan dari Hari 6.
    Schema::table('employees', function (Blueprint $table) {
        $table->foreign('last_import_batch_id')
            ->references('id')->on('import_batches')->nullOnDelete();
    });
}

public function down(): void
{
    Schema::table('employees', function (Blueprint $table) {
        $table->dropForeign(['last_import_batch_id']);
    });
    Schema::dropIfExists('import_batches');
}
};
