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
        Schema::create('pet_vaccination_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pet_id')->constrained()->cascadeOnDelete();
            $table->string('vaccine_name');
            $table->date('applied_at');
            $table->date('next_due_at')->nullable();
            $table->string('professional')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['pet_id', 'applied_at']);
            $table->index(['pet_id', 'next_due_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pet_vaccination_records');
    }
};
