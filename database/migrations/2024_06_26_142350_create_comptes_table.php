<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comptes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('mouhasibe_companies')->cascadeOnDelete();
            $table->string('numero_compte', 20);
            $table->string('nom');
            $table->string('type', 50);
            $table->unsignedTinyInteger('classe');
            $table->timestamps();
            $table->unique(['company_id', 'numero_compte']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comptes');
    }
};
