<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Indépendant du rôle : un propriétaire d'entreprise peut aussi être fournisseur.
            $table->boolean('is_supplier')->default(false);
            $table->string('last_space', 20)->nullable();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->decimal('price', 15, 2)->nullable();
            $table->unsignedInteger('quantity')->default(0);
        });

        // Ceux qui ont déjà ajouté un produit sont des fournisseurs.
        DB::table('users')->whereIn('id', DB::table('products')->select('fournisseur_user_id'))
            ->update(['is_supplier' => true]);
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['price', 'quantity']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['is_supplier', 'last_space']));
    }
};
