<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('position_needs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->string('position_name', 150);
            $table->string('position_level', 100)->default('');
            $table->unsignedSmallInteger('required_count');
            $table->string('notes', 300)->nullable();
            $table->timestamps();
            $table->unique(['department_id', 'position_name', 'position_level'], 'position_needs_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('position_needs');
    }
};
