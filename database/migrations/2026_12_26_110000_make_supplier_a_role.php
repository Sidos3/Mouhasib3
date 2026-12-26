<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Un compte est soit fournisseur, soit administrateur d'entreprise, jamais les deux. */
    public function up(): void
    {
        // Un administrateur reste administrateur ; ses produits sont conservés en base.
        DB::table('users')->where('is_supplier', true)->where('role', 'user')->update(['role' => 'fournisseur']);

        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['is_supplier', 'last_space']));
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_supplier')->default(false);
            $table->string('last_space', 20)->nullable();
        });

        DB::table('users')->where('role', 'fournisseur')->update(['is_supplier' => true, 'role' => 'user']);
    }
};
