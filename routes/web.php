<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\BalanceController;
use App\Http\Controllers\CommandeController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ComptableController;
use App\Http\Controllers\CompteController;
use App\Http\Controllers\CompteResultatController;
use App\Http\Controllers\EntryController;
use App\Http\Controllers\GestionController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\TravailController;
use App\Http\Controllers\VendeurController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

// Présentation du programme et choix de l'activité, avant l'inscription
Route::view('/', 'accueil')->middleware('guest')->name('accueil');

// Choix de la langue, conservé un an, même après déconnexion
Route::get('/langue/{langue}', fn (string $langue) => back()->withCookie(cookie('locale', $langue, 60 * 24 * 365)))
    ->whereIn('langue', SetLocale::LANGUES)->name('langue');

// Lien de confirmation reçu par e-mail
Route::get('/confirmation/{token}', [RegisterController::class, 'confirmEmail'])->name('confirmation');

// Visiteurs non connectés
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::get('/password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::get('/password/reset/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');

    Route::middleware('throttle:auth')->group(function () {
        Route::post('/login', [LoginController::class, 'login']);
        Route::post('/register', [RegisterController::class, 'register']);
        Route::post('/password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
        Route::post('/password/reset', [ResetPasswordController::class, 'reset'])->name('password.update');
    });
});

// Lien d'un comptable : retenu jusqu'à l'inscription
Route::get('/invitation/{code}', function (string $code) {
    session(['invitation' => $code]);

    return redirect()->route('accueil');
})->name('invitation');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/home', [HomeController::class, 'index'])->name('home');

    // Services
    Route::get('/our-service', [ServiceController::class, 'index'])->name('OurService');
    Route::post('/our-service', [ServiceController::class, 'choose'])->name('activity.choose');
    Route::get('/AdminService', [ServiceController::class, 'ServiceAdmin'])->name('ServiceAdmin');

    // Espace fournisseur
    Route::middleware('supplier')->group(function () {
        Route::get('/fournisseur/dashboard', [ProductController::class, 'index'])->name('supplier.dashboard');
        Route::get('/fournisseur/commandes', [CommandeController::class, 'recues'])->name('supplier.commandes');
        Route::post('/fournisseur/commandes/{commande}', [CommandeController::class, 'repondre'])->whereNumber('commande')->name('supplier.commandes.repondre');
        Route::resource('products', ProductController::class)->except(['index', 'show'])->whereNumber('product');
    });

    // Comptables à la recherche d'entreprises
    Route::middleware('comptable')->group(function () {
        Route::get('/travail', [TravailController::class, 'index'])->name('travail.index');
        Route::put('/travail/profil', [TravailController::class, 'profil'])->name('travail.profil');
        Route::post('/travail/entreprises/{company}', [TravailController::class, 'postuler'])->whereNumber('company')->name('travail.postuler');
        Route::post('/travail/offres/{demande}', [TravailController::class, 'repondreOffre'])->whereNumber('demande')->name('travail.repondre');
    });

    // Entreprises
    Route::post('/create-company', [CompanyController::class, 'createCompany'])->name('create.company');
    Route::post('/companies/{company}/switch', [CompanyController::class, 'switch'])->whereNumber('company')->name('companies.switch');

    Route::get('/superadmin/dashboard', [SuperAdminController::class, 'dashboard'])
        ->middleware('superadmin')->name('superadmin.dashboard');

    // Comptabilité de l'entreprise active
    Route::middleware('company')->group(function () {
        Route::get('/admin/dashboard', [ComptableController::class, 'dashboard'])->middleware('admin')->name('admin.dashboard');
        Route::middleware('admin')->group(function () {
            Route::get('/comptable', [TravailController::class, 'entreprise'])->name('company.comptable');
            Route::put('/comptable/avis', [TravailController::class, 'noter'])->name('company.comptable.noter');
            Route::delete('/comptable', [TravailController::class, 'retirer'])->name('company.comptable.retirer');
            Route::post('/comptable/ajouter', [CompanyController::class, 'storeComptable'])->name('company.comptable.store');
            Route::put('/comptable/recherche', [TravailController::class, 'recherche'])->name('company.comptable.recherche');
            Route::post('/comptable/offres/{comptable}', [TravailController::class, 'proposer'])->whereNumber('comptable')->name('company.comptable.proposer');
            Route::post('/comptable/candidatures/{demande}', [TravailController::class, 'repondreCandidature'])->whereNumber('demande')->name('company.comptable.repondre');
        });
        Route::get('/comptable/dashboard', [ComptableController::class, 'dashboard'])->middleware('comptable')->name('comptable.dashboard');

        // Gestion quotidienne : ouverte aussi aux vendeurs
        Route::middleware('role:admin,comptable,vendeur')->group(function () {
            Route::get('/caisse', [GestionController::class, 'caisse'])->name('caisse.index');
            Route::post('/caisse', [GestionController::class, 'vendre'])->name('caisse.vendre');
            Route::get('/caisse/recus/{operation}', [GestionController::class, 'recu'])->whereNumber('operation')->name('caisse.recu');
            Route::get('/contacts', [GestionController::class, 'contacts'])->name('contacts.index');
            Route::post('/contacts', [GestionController::class, 'ajouterContact'])->name('contacts.store');
            Route::get('/contacts/{contact}', [GestionController::class, 'contact'])->whereNumber('contact')->name('contacts.show');
            Route::post('/contacts/{contact}/paiements', [GestionController::class, 'payer'])->whereNumber('contact')->name('contacts.payer');
        });

        Route::middleware('admin')->group(function () {
            Route::resource('vendeurs', VendeurController::class)->only(['index', 'store', 'update', 'destroy'])->whereNumber('vendeur');
        });

        Route::middleware('role:admin,comptable')->group(function () {
            Route::get('/espace', [GestionController::class, 'espace'])->name('espace');
            Route::resource('articles', ArticleController::class)->except('show')->whereNumber('article');
            Route::get('/operations', [GestionController::class, 'operations'])->name('operations.index');
            Route::post('/operations/{operation}/annuler', [GestionController::class, 'annuler'])->whereNumber('operation')->name('operations.annuler');
            Route::post('/contacts/{contact}/ancienne-dette', [GestionController::class, 'ancienneDette'])->whereNumber('contact')->name('contacts.ancienne');
            Route::get('/commandes', [CommandeController::class, 'index'])->name('commandes.index');
            Route::get('/commandes/fournisseurs/{fournisseur}', [CommandeController::class, 'create'])->whereNumber('fournisseur')->name('commandes.create');
            Route::post('/commandes/fournisseurs/{fournisseur}', [CommandeController::class, 'store'])->whereNumber('fournisseur')->name('commandes.store');
            Route::post('/commandes/{commande}/annuler', [CommandeController::class, 'annuler'])->whereNumber('commande')->name('commandes.annuler');
            Route::get('/commandes/{commande}/reception', [CommandeController::class, 'reception'])->whereNumber('commande')->name('commandes.reception');
            Route::post('/commandes/{commande}/reception', [CommandeController::class, 'recevoir'])->whereNumber('commande')->name('commandes.recevoir');
            Route::get('/achats/nouveau', [GestionController::class, 'achat'])->name('achats.create');
            Route::post('/achats', [GestionController::class, 'acheter'])->name('achats.store');
            Route::get('/depenses/nouvelle', [GestionController::class, 'depense'])->name('depenses.create');
            Route::post('/depenses', [GestionController::class, 'depenser'])->name('depenses.store');
            Route::get('/cloture', [GestionController::class, 'cloture'])->name('cloture.index');
            Route::post('/cloture', [GestionController::class, 'cloturer'])->name('cloture.store');

            Route::get('/journals/export', [JournalController::class, 'export'])->name('journals.export');
            Route::resource('journals', JournalController::class)->except('show')->whereNumber('journal');
            Route::resource('comptes', CompteController::class)->except(['show', 'create'])->whereNumber('compte');

            Route::get('/grand-livre', [EntryController::class, 'index'])->name('grand-livre.index');
            Route::get('/balance', [BalanceController::class, 'index'])->name('balance.index');
            Route::get('/compte-resultat', [CompteResultatController::class, 'index'])->name('compte-resultat.index');
        });
    });
});
