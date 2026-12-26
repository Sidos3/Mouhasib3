<?php

namespace Tests\Feature;

use App\Mail\ComptableRegistered;
use App\Mail\RegistrationMail;
use App\Mail\ResetPasswordEmail;
use App\Models\Company;
use App\Models\Entry;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ComptabiliteTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $nom, string $role): User
    {
        $u = User::create(['username' => $nom, 'email' => "$nom@example.com", 'password' => Hash::make('password'), 'role' => $role]);
        $u->forceFill(['is_confirmed' => true])->save();

        return $u;
    }

    private function entreprise(string $nom, ?User $comptable = null): Company
    {
        $company = Company::create([
            'company_name' => $nom,
            'admin_user_id' => $this->user("admin$nom", 'admin')->id,
            'comptable_user_id' => ($comptable ?? $this->user("comptable$nom", 'comptable'))->id,
        ]);
        foreach ([['512', 'Banque', 'Actif', 5], ['607', 'Achats', 'Dépense', 6], ['707', 'Ventes', 'Revenu', 7]] as [$n, $l, $t, $c]) {
            $company->comptes()->create(['numero_compte' => $n, 'nom' => $l, 'type' => $t, 'classe' => $c]);
        }

        return $company;
    }

    private function ecriture(Company $c, string $debit, string $credit, $montant, string $date, array $plus = []): array
    {
        $id = fn ($n) => $c->comptes()->where('numero_compte', $n)->value('id');

        return array_replace([
            'date' => $date, 'libelle' => "Op $debit/$credit", 'code_journal' => 'General',
            'lignes' => [
                ['compte_id' => $id($debit), 'debit' => $montant, 'credit' => ''],
                ['compte_id' => $id($credit), 'debit' => '', 'credit' => $montant],
            ],
        ], $plus);
    }

    public function test_un_visiteur_ne_voit_rien(): void
    {
        foreach (['/home', '/journals', '/journals/export', '/comptes', '/grand-livre', '/balance', '/compte-resultat', '/admin/dashboard', '/comptable/dashboard', '/superadmin/dashboard', '/AdminService'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->post('/journals')->assertRedirect('/login');
        $this->delete('/comptes/1')->assertRedirect('/login');
    }

    public function test_toutes_les_pages_s_affichent(): void
    {
        $c = $this->entreprise('A');
        foreach (['/login', '/register', '/password/reset', '/password/reset/abc'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->actingAs($c->comptable)->post('/journals', $this->ecriture($c, '512', '707', '100', now()->toDateString()));
        $id = Journal::value('id');
        foreach (['/comptable/dashboard', '/journals', '/journals/create', "/journals/$id/edit", '/comptes', '/comptes/'.$c->comptes()->value('id').'/edit', '/grand-livre', '/balance', '/compte-resultat'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($c->admin)->get('/admin/dashboard')->assertOk();
        $this->get('/superadmin/dashboard')->assertForbidden();
        foreach (['/AdminService', '/our-service', '/FournisseurService'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->actingAs($this->user('chef', 'superadmin'))->get('/superadmin/dashboard')->assertOk();
        $this->actingAs($this->user('simple', 'user'))->get('/home')->assertOk();
        $this->get('/journals')->assertRedirect('/AdminService');
        $this->actingAs($this->user('seul', 'comptable'))->get('/journals')->assertForbidden();
    }

    public function test_une_ecriture_desequilibree_est_refusee(): void
    {
        $c = $this->entreprise('A');
        $this->actingAs($c->comptable);
        $ok = $this->ecriture($c, '512', '707', '100', '2026-01-10');

        $cas = [];
        $cas['inégal'] = $ok; $cas['inégal']['lignes'][1]['credit'] = '99.99';
        $cas['une ligne'] = $ok; unset($cas['une ligne']['lignes'][1]);
        $cas['deux côtés'] = $ok; $cas['deux côtés']['lignes'][0]['credit'] = '100'; $cas['deux côtés']['lignes'][1]['debit'] = '100';
        $cas['zéro'] = $this->ecriture($c, '512', '707', '0', '2026-01-10');
        $cas['négatif'] = $this->ecriture($c, '512', '707', '-5', '2026-01-10');
        $cas['trois décimales'] = $this->ecriture($c, '512', '707', '1.001', '2026-01-10');
        foreach ($cas as $nom => $data) {
            $this->assertTrue($this->post('/journals', $data)->getSession()->has('errors'), $nom);
            $this->app['session']->flush();
            $this->actingAs($c->comptable);
        }
        $this->assertSame(0, Journal::count());
        $this->assertSame(0, Entry::count());

        $this->post('/journals', $ok)->assertRedirect('/journals')->assertSessionHasNoErrors();
        $this->assertSame(2, Entry::count());
    }

    public function test_les_etats_sont_calcules_depuis_les_ecritures(): void
    {
        $c = $this->entreprise('A');
        $this->actingAs($c->comptable);
        $this->post('/journals', $this->ecriture($c, '512', '707', '50', '2025-12-31'));
        $this->post('/journals', $this->ecriture($c, '512', '707', '1000.10', '2026-01-01'));
        $this->post('/journals', $this->ecriture($c, '607', '512', '300.20', '2026-12-31'));
        $this->post('/journals', $this->ecriture($c, '512', '707', '7', '2027-01-01'));
        $q = '?du=2026-01-01&au=2026-12-31';

        $etat = $this->get("/compte-resultat$q")->viewData('etat');
        $this->assertSame([100010, 30020, 69990], [$etat->totalProduits, $etat->totalCharges, $etat->resultat]);
        $this->assertSame(74990, $etat->tresorerie);

        $lignes = $this->get("/balance$q")->viewData('lignes');
        $this->assertSame($lignes->sum('debit'), $lignes->sum('credit'));
        $this->assertSame(0, $lignes->sum('solde'));
        $banque = $lignes->first(fn ($l) => $l->compte->numero_compte === '512');
        $this->assertSame([5000, 100010, 30020, 74990], [$banque->initial, $banque->debit, $banque->credit, $banque->solde]);

        $banque = $this->get("/grand-livre$q")->viewData('lignes')->first(fn ($l) => $l->compte->numero_compte === '512');
        $this->assertSame([105010, 74990], $banque->details->pluck('solde')->all());
    }

    public function test_modifier_et_supprimer_une_ecriture_met_a_jour_les_lignes(): void
    {
        $c = $this->entreprise('A');
        $this->actingAs($c->comptable)->post('/journals', $this->ecriture($c, '512', '707', '100', '2026-01-10'));
        $id = Journal::value('id');
        $this->put("/journals/$id", $this->ecriture($c, '512', '707', '250', '2026-01-10'))->assertSessionHasNoErrors();
        $this->assertEquals(250, Entry::sum('debit'));
        $this->assertSame(2, Entry::count());
        $this->delete("/journals/$id");
        $this->assertSame(0, Entry::count());
    }

    public function test_les_entreprises_sont_isolees(): void
    {
        $a = $this->entreprise('A');
        $b = $this->entreprise('B');
        $this->actingAs($a->comptable)->post('/journals', $this->ecriture($a, '512', '707', '100', '2026-01-10', ['libelle' => 'SecretA']));
        $id = Journal::value('id');
        $compteA = $a->comptes()->value('id');

        $this->actingAs($b->comptable);
        $this->get('/journals')->assertOk()->assertDontSee('SecretA');
        $this->assertStringNotContainsString('SecretA', $this->get('/journals/export')->streamedContent());
        $this->get("/journals/$id/edit")->assertNotFound();
        $this->put("/journals/$id", $this->ecriture($b, '512', '707', '1', '2026-01-10'))->assertNotFound();
        $this->delete("/journals/$id")->assertNotFound();
        $this->get("/comptes/$compteA/edit")->assertNotFound();
        $this->delete("/comptes/$compteA")->assertNotFound();
        $this->post("/companies/{$a->id}/switch")->assertNotFound();
        // Utiliser les comptes d'une autre entreprise dans une écriture
        $this->post('/journals', $this->ecriture($a, '512', '707', '5', '2026-01-10'))->assertSessionHasErrors();
        $this->withSession(['company_id' => $a->id])->get('/journals')->assertDontSee('SecretA');
        $this->assertSame(1, Journal::count());
    }

    public function test_un_comptable_gere_plusieurs_entreprises(): void
    {
        $comptable = $this->user('cabinet', 'comptable');
        $a = $this->entreprise('A', $comptable);
        $b = $this->entreprise('B', $comptable);
        $this->actingAs($comptable)->post("/companies/{$b->id}/switch");
        $this->post('/journals', $this->ecriture($b, '512', '707', '100', '2026-01-10'))->assertSessionHasNoErrors();
        $this->assertSame([0, 1], [$a->journals()->count(), $b->journals()->count()]);
    }

    public function test_regles_du_plan_comptable(): void
    {
        $c = $this->entreprise('A');
        $this->actingAs($c->comptable)->post('/journals', $this->ecriture($c, '512', '707', '100', '2026-01-10'));
        $this->delete('/comptes/'.$c->comptes()->where('numero_compte', '512')->value('id'))->assertSessionHas('error');
        $this->assertSame(3, $c->comptes()->count());

        $data = ['nom' => 'Loyer', 'type' => 'Dépense', 'classe' => 6, 'numero_compte' => '613'];
        $this->post('/comptes', ['numero_compte' => '713'] + $data)->assertSessionHasErrors('numero_compte');
        $this->post('/comptes', ['type' => 'Actif'] + $data)->assertSessionHasErrors('type');
        $this->post('/comptes', ['numero_compte' => '607'] + $data)->assertSessionHasErrors('numero_compte');
        $this->post('/comptes', $data)->assertSessionHasNoErrors();
        $this->entreprise('B')->comptes()->create($data); // même numéro, autre entreprise
        $this->assertSame(4, $c->comptes()->count());
    }

    public function test_export_csv_neutralise_les_formules(): void
    {
        $c = $this->entreprise('A');
        $this->actingAs($c->comptable)->post('/journals', $this->ecriture($c, '512', '707', '12.5', '2026-01-10', ['libelle' => '=1+1']));
        $csv = $this->get('/journals/export?mois=2026-01')->streamedContent();
        $this->assertStringContainsString("'=1+1;12,50;0,00", $csv);
        $this->assertStringNotContainsString('1+1', $this->get('/journals/export?mois=2026-02')->streamedContent());
    }

    public function test_inscription_confirmation_connexion(): void
    {
        Mail::fake();
        $this->post('/register', ['username' => 'ali', 'email' => 'ali@example.com', 'phone_number' => '22', 'role' => 'superadmin', 'password' => 'motdepasse', 'password_confirmation' => 'motdepasse'])->assertRedirect('/login');
        $u = User::firstWhere('username', 'ali');
        $this->assertSame('user', $u->role);
        $this->post('/login', ['username' => 'ali', 'password' => 'motdepasse'])->assertSessionHasErrors('username');
        $this->assertGuest();

        $url = null;
        Mail::assertSent(RegistrationMail::class, function ($m) use (&$url) { $m->render(); $url = $m->details['confirmation_url']; return true; });
        $this->get($url)->assertRedirect('/login');
        $this->post('/login', ['username' => 'ali', 'password' => 'motdepasse'])->assertRedirect('/home');
        $this->assertAuthenticated();
    }

    public function test_creation_d_entreprise_et_invitation_du_comptable(): void
    {
        Mail::fake();
        $u = $this->user('patron', 'user');
        $data = ['company_name' => 'Boutique', 'company_address' => 'Nouakchott', 'email' => 'c@example.com', 'fullname' => 'comptable1', 'phone_number' => '33'];
        $this->actingAs($u)->post('/create-company', $data)->assertRedirect('/admin/dashboard');
        $this->assertSame('admin', $u->fresh()->role);
        $this->get('/admin/dashboard')->assertOk()->assertSee('Boutique');

        $url = null;
        Mail::assertSent(ComptableRegistered::class, function ($m) use (&$url) { $m->render(); $url = $m->confirmationUrl; return true; });
        $this->post('/logout');
        $this->get($url)->assertOk();
        $token = basename(parse_url($url, PHP_URL_PATH));
        $this->post('/password/reset', ['token' => $token, 'email' => 'c@example.com', 'password' => 'nouveaumdp', 'password_confirmation' => 'nouveaumdp'])->assertRedirect('/login');
        $this->post('/login', ['username' => 'comptable1', 'password' => 'nouveaumdp'])->assertRedirect('/home');
        $this->get('/comptable/dashboard')->assertOk()->assertSee('Boutique');

        // Un comptable existant est rattaché, un autre rôle est refusé.
        $this->actingAs($u->fresh())->post('/create-company', ['company_name' => 'Deux', 'company_address' => 'x', 'email' => 'c@example.com'])->assertSessionHasNoErrors();
        $this->assertSame(2, User::firstWhere('username', 'comptable1')->accessibleCompanies()->count());
        $this->post('/create-company', ['company_name' => 'Trois', 'company_address' => 'x', 'email' => 'patron@example.com'])->assertSessionHasErrors('email');
        $this->assertSame(2, Company::count());
    }

    public function test_mot_de_passe_oublie(): void
    {
        Mail::fake();
        $this->user('ali', 'user');
        $this->post('/password/email', ['email' => 'ali@example.com'])->assertSessionHas('success');
        $this->post('/password/email', ['email' => 'inconnu@example.com'])->assertSessionHas('success');
        Mail::assertSent(ResetPasswordEmail::class, 1);
        Mail::assertSent(ResetPasswordEmail::class, fn ($m) => str_contains($m->render(), '/password/reset/'));
    }

    public function test_ajout_de_produit(): void
    {
        $this->actingAs($this->user('f', 'user'))->post('/products', ['product_name' => 'Riz'])->assertSessionHas('success');
        $this->assertDatabaseHas('products', ['product_name' => 'Riz']);
    }
}
