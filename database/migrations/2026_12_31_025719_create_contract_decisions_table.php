<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contract_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->date('previous_end');
            $table->date('new_end')->nullable(); // kosong = tidak diperpanjang
            $table->string('note', 300)->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'previous_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_decisions');
    }
};
