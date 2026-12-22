<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kgb_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kgb_record_id')->constrained('kgb_records')->restrictOnDelete();
            $table->string('from_status', 25)->nullable();
            $table->string('to_status', 25);
            $table->text('note')->nullable();
            $table->timestamp('changed_at')->useCurrent();
            $table->timestamps();

            $table->index(['kgb_record_id', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kgb_status_histories');
    }
};
