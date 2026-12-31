<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotion_requirements', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('promotion_record_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_record_id')->constrained()->restrictOnDelete();
            $table->foreignId('promotion_requirement_id')->constrained()->restrictOnDelete();
            $table->string('name', 200); // salinan nama saat dipakai
            $table->boolean('is_done')->default(false);
            $table->date('done_at')->nullable();
            $table->timestamps();
            $table->unique(['promotion_record_id', 'promotion_requirement_id'], 'prr_record_requirement_unique');
        });

        Schema::create('promotion_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_record_id')->constrained()->restrictOnDelete();
            $table->string('from_status', 25)->nullable();
            $table->string('to_status', 25);
            $table->string('note', 300)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_status_histories');
        Schema::dropIfExists('promotion_record_requirements');
        Schema::dropIfExists('promotion_requirements');
    }
};
