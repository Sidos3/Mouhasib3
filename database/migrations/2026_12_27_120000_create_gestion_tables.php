<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Vendeur : employé d'une seule entreprise.
        Schema::table('users', fn (Blueprint $t) => $t->foreignId('employer_company_id')->nullable()->constrained('mouhasibe_companies')->nullOnDelete());
        // Écriture créée par une opération : elle s'annule depuis l'opération, pas depuis le journal.
        Schema::table('journals', fn (Blueprint $t) => $t->boolean('automatic')->default(false));

        Schema::create('articles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('mouhasibe_companies')->cascadeOnDelete();
            $t->string('name');
            $t->string('category', 100)->nullable();
            $t->string('barcode', 50)->nullable();
            $t->decimal('sale_price', 15, 2);
            $t->decimal('cost_price', 15, 2)->default(0);
            $t->boolean('track_stock')->default(true);
            $t->decimal('quantity', 14, 3)->default(0);
            $t->decimal('min_quantity', 14, 3)->default(0);
            $t->date('expires_at')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->unique(['company_id', 'barcode']);
        });

        Schema::create('contacts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('mouhasibe_companies')->cascadeOnDelete();
            $t->string('type', 20); // client | fournisseur
            $t->string('name');
            $t->string('phone', 20)->nullable();
            $t->timestamps();
        });

        Schema::create('operations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('mouhasibe_companies')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('contact_id')->nullable()->constrained('contacts')->restrictOnDelete();
            $t->foreignId('journal_id')->nullable()->constrained('journals')->nullOnDelete();
            $t->string('type', 20);
            $t->unsignedInteger('number');
            $t->date('date');
            $t->decimal('total', 15, 2);
            $t->decimal('paid', 15, 2);
            $t->string('method', 20);
            $t->string('note')->nullable();
            $t->uuid('token'); // évite d'enregistrer deux fois le même envoi
            $t->timestamp('cancelled_at')->nullable();
            $t->timestamps();
            $t->unique(['company_id', 'token']);
            $t->unique(['company_id', 'number']);
            $t->index(['company_id', 'type', 'date']);
        });

        Schema::create('operation_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('operation_id')->constrained()->cascadeOnDelete();
            $t->foreignId('article_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->decimal('quantity', 14, 3);
            $t->decimal('unit_price', 15, 2);
            $t->decimal('unit_cost', 15, 2)->default(0);
            $t->boolean('stocked')->default(true);
            $t->decimal('total', 15, 2);
        });

        Schema::create('cash_closings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('mouhasibe_companies')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->decimal('expected', 15, 2);
            $t->decimal('counted', 15, 2);
            $t->decimal('deposited', 15, 2)->default(0);
            $t->decimal('withdrawn', 15, 2)->default(0);
            $t->string('note')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['cash_closings', 'operation_lines', 'operations', 'contacts', 'articles'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('journals', fn (Blueprint $t) => $t->dropColumn('automatic'));
        Schema::table('users', fn (Blueprint $t) => $t->dropConstrainedForeignId('employer_company_id'));
    }
};
