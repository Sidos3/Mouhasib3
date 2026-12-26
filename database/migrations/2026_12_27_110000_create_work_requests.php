<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Profil du comptable, visible des entreprises seulement s'il cherche du travail.
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_available')->default(false);
            $table->string('city', 100)->nullable();
            $table->unsignedTinyInteger('experience')->nullable();
            $table->string('bio', 500)->nullable();
        });

        Schema::table('mouhasibe_companies', fn (Blueprint $table) => $table->boolean('seeks_accountant')->default(false));

        // Une seule ligne par couple entreprise / comptable.
        Schema::create('work_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('mouhasibe_companies')->cascadeOnDelete();
            $table->foreignId('comptable_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('sender', 20); // entreprise | comptable
            $table->string('status', 20)->default('pending'); // pending | accepted | refused | closed
            $table->string('message', 500)->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'comptable_user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_requests');
        Schema::table('mouhasibe_companies', fn (Blueprint $table) => $table->dropColumn('seeks_accountant'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['is_available', 'city', 'experience', 'bio']));
    }
};
