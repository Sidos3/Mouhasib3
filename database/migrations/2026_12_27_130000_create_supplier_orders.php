<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commandes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('mouhasibe_companies')->cascadeOnDelete();
            $t->foreignId('fournisseur_user_id')->constrained('users')->cascadeOnDelete();
            $t->uuid('token');
            $t->string('status', 20)->default('pending'); // pending | accepted | refused | cancelled | received
            $t->decimal('total', 15, 2);
            $t->string('message', 500)->nullable();
            $t->timestamps();
            $t->unique(['company_id', 'token']);
        });

        Schema::create('commande_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('commande_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->unsignedInteger('quantity');
            $t->decimal('unit_price', 15, 2);
        });

        // Un seul avis par entreprise et par comptable.
        Schema::create('avis', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('mouhasibe_companies')->cascadeOnDelete();
            $t->foreignId('comptable_user_id')->constrained('users')->cascadeOnDelete();
            $t->unsignedTinyInteger('stars');
            $t->string('comment', 500)->nullable();
            $t->timestamps();
            $t->unique(['company_id', 'comptable_user_id']);
        });

        Schema::table('contacts', fn (Blueprint $t) => $t->foreignId('fournisseur_user_id')->nullable()->constrained('users')->nullOnDelete());
        Schema::table('users', function (Blueprint $t) {
            $t->string('referral_code', 20)->nullable()->unique();
            $t->foreignId('referrer_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('referrer_id');
            $t->dropUnique(['referral_code']);
            $t->dropColumn('referral_code');
        });
        Schema::table('contacts', fn (Blueprint $t) => $t->dropConstrainedForeignId('fournisseur_user_id'));
        foreach (['avis', 'commande_lines', 'commandes'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
