<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pet_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pet_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->date('occurred_at');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['pet_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pet_milestones');
    }
};
