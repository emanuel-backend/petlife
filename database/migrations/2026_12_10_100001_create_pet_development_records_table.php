<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pet_development_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pet_id')->constrained()->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->text('description');
            $table->date('observed_at');
            $table->timestamps();

            $table->index(['pet_id', 'observed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pet_development_records');
    }
};
