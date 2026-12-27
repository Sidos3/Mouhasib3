<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Operation;
use App\Models\User;
use App\Services\Gestion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class GestionTest extends TestCase
{
    use RefreshDatabase;

    private Company $c;

    private Article $riz;

    protected function setUp(): void
    {
        parent::setUp();
        $u = User::create(['username' => 'patron', 'email' => 'p@example.com', 'password' => 'x', 'role' => 'admin']);
        $this->c = Company::create(['company_name' => 'Nour', 'admin_user_id' => $u->id]);
        $this->riz = $this->c->articles()->create(['name' => 'Riz', 'sale_price' => 100, 'cost_price' => 70, 'quantity' => 10, 'min_quantity' => 2]);
        $this->actingAs($u);
    }

    private function vente(array $plus = [], $quantite = 2)
    {
        return $this->post('/caisse', $plus + ['token' => (string) Str::uuid(), 'method' => 'especes', 'lignes' => [['article_id' => $this->riz->id, 'quantity' => $quantite]]]);
    }

    /** Solde (débit - crédit) d'un compte. */
    private function solde(string $numero): float
    {
        $compte = $this->c->comptes()->where('numero_compte', $numero)->first();

        return $compte ? (float) $compte->entries()->sum('debit') - (float) $compte->entries()->sum('credit') : 0.0;
    }

    private function equilibre(): void
    {
        foreach ($this->c->journals()->with('entries')->get() as $j) {
            $this->assertEquals($j->entries->sum('debit'), $j->entries->sum('credit'));
        }
    }

    public function test_une_vente_baisse_le_stock_et_cree_l_ecriture(): void
    {
        $this->vente(['recu' => 500], 2.5)->assertSessionHasNoErrors()->assertSessionHas('rendu', 25000);
        $this->assertEquals(7.5, $this->riz->refresh()->quantity);
        $this->assertSame([250.0, -250.0], [$this->solde('57'), $this->solde('707')]);
        $this->get('/caisse/recus/'.Operation::value('id'))->assertOk()->assertSee('250,00');
        $page = $this->get('/espace')->assertOk();
        $this->assertSame([25000, 1, 7500], [$page->viewData('total'), $page->viewData('nombre'), $page->viewData('marge')]);

        $this->vente([], 8)->assertSessionHasErrors('operation');
        $this->vente(['lignes' => [['article_id' => $this->riz->id, 'quantity' => 4], ['article_id' => $this->riz->id, 'quantity' => 4]]])->assertSessionHasErrors('operation');
        $this->vente(['lignes' => [['article_id' => $this->riz->id, 'quantity' => -1]]])->assertSessionHasErrors();
        $this->assertEquals(7.5, $this->riz->refresh()->quantity);
        $this->assertSame(1, Operation::count());
        $this->equilibre();
    }

    public function test_le_meme_envoi_deux_fois_ne_vend_qu_une_fois(): void
    {
        $t = ['token' => (string) Str::uuid(), 'recu' => 0, 'client_nom' => 'Sidi'];
        $this->vente($t)->assertSessionHasNoErrors();
        $this->vente($t)->assertSessionHasNoErrors();
        $this->assertSame([1, 1], [Operation::count(), Contact::count()]);
        $this->assertEquals(8, $this->riz->refresh()->quantity);
    }

    public function test_dette_client_paiement_et_rappel(): void
    {
        $this->vente(['recu' => 50])->assertSessionHasErrors('operation'); // dette sans client
        $this->assertEquals(10, $this->riz->refresh()->quantity);
        $this->vente(['recu' => 50, 'client_nom' => 'Sidi', 'client_tel' => '22 33 44 55'])->assertSessionHasNoErrors();
        $sidi = Contact::first();
        $this->assertSame(15000, $sidi->dette());
        $this->assertSame(150.0, $this->solde('411'));
        $this->get('/contacts')->assertOk()->assertSee('https://wa.me/22222334455?text=', false);

        $payer = fn ($m) => $this->post("/contacts/{$sidi->id}/paiements", ['token' => (string) Str::uuid(), 'method' => 'mobile', 'montant' => $m]);
        $payer(151)->assertSessionHasErrors('operation');
        $payer(100)->assertSessionHasNoErrors();
        $this->assertSame([5000, 50.0, 100.0], [$sidi->dette(), $this->solde('411'), $this->solde('517')]);

        // La vente ne s'annule pas tant que le paiement existe
        [$vente, $paiement] = [Operation::where('type', 'vente')->first(), Operation::where('type', 'encaissement')->first()];
        $this->post("/operations/{$vente->id}/annuler")->assertSessionHasErrors('operation');
        $this->assertNull($vente->refresh()->cancelled_at);
        $this->post("/operations/{$paiement->id}/annuler")->assertSessionHasNoErrors();
        $this->post("/operations/{$vente->id}/annuler")->assertSessionHasNoErrors();
        $this->post("/operations/{$vente->id}/annuler")->assertSessionHasErrors('operation');
        $this->assertSame([0, 0.0, 0.0, 0.0], [$sidi->dette(), $this->solde('411'), $this->solde('57'), $this->solde('707')]);
        $this->assertEquals(10, $this->riz->refresh()->quantity);
        $this->equilibre();
    }

    public function test_la_dette_date_du_plus_ancien_impaye(): void
    {
        $o = fn ($type, $date, $total, $paye) => (new Operation(['type' => $type, 'date' => $date, 'total' => $total, 'paid' => $paye]));
        $r = Contact::calculer(collect([$o('vente', '2026-01-05', 100, 0), $o('vente', '2026-03-05', 80, 30), $o('encaissement', '2026-04-01', 100, 100)]));
        $this->assertSame([5000, '2026-03-05'], [$r['dette'], $r['depuis']->toDateString()]);
    }

    public function test_ancienne_dette_sans_effet_sur_le_resultat(): void
    {
        $c = $this->c->contacts()->create(['type' => 'client', 'name' => 'Sidi']);
        $this->post("/contacts/{$c->id}/ancienne-dette", ['token' => (string) Str::uuid(), 'ancienne' => 500, 'date' => '2025-01-01'])->assertSessionHasNoErrors();
        $this->assertSame([50000, 500.0, -500.0, 0.0], [$c->dette(), $this->solde('411'), $this->solde('108'), $this->solde('707')]);
    }

    public function test_achat_a_credit_et_depense(): void
    {
        $f = $this->c->contacts()->create(['type' => 'fournisseur', 'name' => 'Grossiste']);
        $achat = ['token' => (string) Str::uuid(), 'date' => now()->toDateString(), 'method' => 'especes', 'recu' => 200,
            'lignes' => [['article_id' => $this->riz->id, 'quantity' => 5, 'unit_price' => 80], ['article_id' => '']]];
        $this->post('/achats', $achat)->assertSessionHasErrors('operation');
        $this->post('/achats', $achat + ['contact_id' => $f->id])->assertSessionHasNoErrors();
        $this->assertEquals([15, 80], [$this->riz->refresh()->quantity, $this->riz->cost_price]);
        $this->assertSame([400.0, -200.0, -200.0], [$this->solde('607'), $this->solde('401'), $this->solde('57')]);
        $this->assertSame(20000, $f->dette());

        $depense = ['token' => (string) Str::uuid(), 'date' => now()->toDateString(), 'method' => 'banque', 'compte' => '613', 'montant' => 300];
        $this->post('/depenses', ['compte' => '707'] + $depense)->assertSessionHasErrors('compte');
        $this->post('/depenses', ['date' => now()->addDay()->toDateString()] + $depense)->assertSessionHasErrors('date');
        $this->post('/depenses', $depense)->assertSessionHasNoErrors();
        $this->assertSame([300.0, -300.0], [$this->solde('613'), $this->solde('512')]);
        $this->equilibre();
    }

    public function test_cloture_enregistre_l_ecart_et_le_depot(): void
    {
        $this->vente(); // 200 en caisse
        $this->post('/cloture', ['compte' => 100, 'depot' => 150])->assertSessionHasErrors('operation');
        $this->post('/cloture', ['compte' => 260])->assertSessionHasNoErrors(); // 60 de fonds de départ
        $this->assertSame([-60.0, 0.0], [$this->solde('108'), $this->solde('758')]);
        $this->post('/cloture', ['compte' => 250, 'depot' => 150, 'retrait' => 60])->assertSessionHasNoErrors();
        $this->assertSame([0.0, 40.0, 10.0, 150.0], [$this->solde('108'), $this->solde('57'), $this->solde('658'), $this->solde('512')]);
        $this->assertSame(4000, app(Gestion::class)->caisse($this->c));
        $this->equilibre();
    }

    public function test_une_ecriture_automatique_ne_se_modifie_pas_dans_le_journal(): void
    {
        $this->vente();
        $id = $this->c->journals()->value('id');
        $this->get('/journals')->assertOk()->assertSee('Écriture automatique');
        $this->get("/journals/$id/edit")->assertNotFound();
        $this->delete("/journals/$id")->assertNotFound();
        $caisse = $this->c->comptes()->where('numero_compte', '57')->first();
        $this->put("/comptes/{$caisse->id}", ['numero_compte' => '571', 'nom' => 'Caisse', 'type' => 'Actif', 'classe' => 5])->assertSessionHas('error');
        $this->assertSame('57', $caisse->refresh()->numero_compte);
    }

    public function test_modifier_un_article_n_efface_pas_une_vente_simultanee(): void
    {
        $this->vente(); // 10 -> 8 pendant que le formulaire affichait 10
        $this->put("/articles/{$this->riz->id}", ['name' => 'Riz', 'sale_price' => 110, 'quantity' => 12, 'quantite_affichee' => 10, 'track_stock' => 1])->assertSessionHasNoErrors();
        $this->assertEquals([10, 110], [$this->riz->refresh()->quantity, $this->riz->sale_price]);
    }

    public function test_le_vendeur_vend_mais_ne_voit_pas_le_reste(): void
    {
        $this->post('/vendeurs', ['username' => 'moussa', 'password' => 'motdepasse'])->assertSessionHasNoErrors();
        $vente = $this->vente() ? Operation::first() : null;
        $moussa = User::where('username', 'moussa')->first();
        $this->post('/logout');
        $this->post('/login', ['username' => 'moussa', 'password' => 'motdepasse'])->assertRedirect('/home');
        $this->get('/home')->assertRedirect('/caisse');
        $this->assertArrayNotHasKey('cout', $this->get('/caisse')->assertOk()->viewData('articles')[0]);
        $this->vente()->assertSessionHasNoErrors();
        foreach (['/espace', '/articles', '/operations', '/cloture', '/journals', '/balance', '/comptes', '/compte-resultat', '/vendeurs', '/comptable', '/admin/dashboard', '/comptable/dashboard', '/journals/export', '/grand-livre'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post("/operations/{$vente->id}/annuler")->assertForbidden();
        $this->post('/create-company', ['company_name' => 'x', 'company_address' => 'y'])->assertForbidden();
        $f = $this->c->contacts()->create(['type' => 'fournisseur', 'name' => 'Grossiste']);
        $this->get("/contacts/{$f->id}")->assertNotFound();
        $this->get('/contacts?type=fournisseur')->assertOk()->assertDontSee('Grossiste');

        $this->actingAs($this->c->admin)->delete("/vendeurs/{$moussa->id}");
        $this->actingAs($moussa->fresh())->get('/caisse')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_les_entreprises_sont_isolees(): void
    {
        $this->vente(['recu' => 0, 'client_nom' => 'Sidi']);
        [$op, $contact] = [Operation::value('id'), Contact::value('id')];
        $u = User::create(['username' => 'b', 'email' => 'b@example.com', 'password' => Hash::make('x'), 'role' => 'admin']);
        $b = Company::create(['company_name' => 'B', 'admin_user_id' => $u->id]);
        $this->actingAs($u);
        foreach (["/caisse/recus/$op", "/contacts/$contact", "/articles/{$this->riz->id}/edit"] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->post("/operations/$op/annuler")->assertNotFound();
        $this->post("/contacts/$contact/paiements", ['token' => (string) Str::uuid(), 'method' => 'especes', 'montant' => 1])->assertNotFound();
        $this->vente()->assertSessionHasErrors('operation');
        $a = $b->articles()->create(['name' => 'Thé', 'sale_price' => 5, 'quantity' => 5]);
        $this->vente(['contact_id' => $contact, 'recu' => 0, 'lignes' => [['article_id' => $a->id, 'quantity' => 1]]])->assertSessionHasErrors('contact_id');
        $this->assertSame(0, $b->operations()->count());
    }
}
