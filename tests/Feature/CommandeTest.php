<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Commande;
use App\Models\Company;
use App\Models\Operation;
use App\Models\User;
use App\Models\WorkRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class CommandeTest extends TestCase
{
    use RefreshDatabase;

    private function compte(string $nom, string $role): User
    {
        return tap(new User(['username' => $nom, 'email' => "$nom@example.com", 'password' => 'x', 'role' => $role]), fn ($u) => $u->forceFill(['is_confirmed' => true])->save());
    }

    public function test_commande_acceptee_puis_recue(): void
    {
        [$patron, $f, $autre] = [$this->compte('patron', 'admin'), $this->compte('grossiste', 'fournisseur'), $this->compte('autre', 'fournisseur')];
        $c = Company::create(['company_name' => 'Nour', 'admin_user_id' => $patron->id]);
        [$riz, $the] = [$f->products()->create(['product_name' => 'Riz', 'price' => 200, 'quantity' => 50]), $f->products()->create(['product_name' => 'Thé', 'price' => 30, 'quantity' => 5])];
        $huile = $autre->products()->create(['product_name' => 'Huile', 'price' => 80, 'quantity' => 9]);
        $article = $c->articles()->create(['name' => 'Riz 5kg', 'sale_price' => 260, 'quantity' => 1]);

        $commander = fn ($q) => $this->actingAs($patron)->post("/commandes/fournisseurs/{$f->id}", ['token' => (string) Str::uuid(), 'quantites' => $q]);
        $commander([$riz->id => 51])->assertSessionHasErrors('commande');
        $commander([$huile->id => 1])->assertSessionHasErrors('commande');
        $commander([$riz->id => '', $the->id => 0])->assertSessionHasErrors('commande');
        $commander([$riz->id => 10, $the->id => 2])->assertSessionHasNoErrors();
        $commande = Commande::sole();
        $this->assertEquals(2060, $commande->total);
        $this->get("/commandes/{$commande->id}/reception")->assertNotFound();

        $this->actingAs($autre)->post("/fournisseur/commandes/{$commande->id}", ['reponse' => 'accepter'])->assertNotFound();
        $this->actingAs($f)->get('/fournisseur/commandes')->assertOk()->assertSee('Nour');
        $this->post("/fournisseur/commandes/{$commande->id}", ['reponse' => 'accepter'])->assertSessionHasNoErrors();
        $this->post("/fournisseur/commandes/{$commande->id}", ['reponse' => 'accepter'])->assertSessionHasErrors('commande');
        $this->assertSame([40, 3], [$riz->refresh()->quantity, $the->refresh()->quantity]);

        [$l1, $l2] = $commande->lines->pluck('id')->all();
        $recevoir = fn ($lignes) => $this->actingAs($patron)->post("/commandes/{$commande->id}/reception", ['method' => 'especes', 'recu' => 60, 'lignes' => $lignes]);
        $recevoir([$l1 => ['article_id' => $article->id], $l2 => []])->assertSessionHasErrors("lignes.$l2.sale_price");
        $recevoir([$l1 => ['article_id' => $article->id], $l2 => ['sale_price' => 45]])->assertSessionHasNoErrors();
        $recevoir([$l1 => ['article_id' => $article->id], $l2 => ['sale_price' => 45]])->assertSessionHasErrors('commande');
        $this->assertEquals([11, 200], [$article->refresh()->quantity, $article->cost_price]);
        $this->assertEquals([2, 45], [Article::where('name', 'Thé')->sole()->quantity, Article::where('name', 'Thé')->sole()->sale_price]);
        $this->assertSame(200000, $c->contacts()->sole()->dette());
        $this->assertSame(1, Operation::count());
    }

    public function test_vente_sans_internet(): void
    {
        $patron = $this->compte('patron', 'admin');
        $c = Company::create(['company_name' => 'Nour', 'admin_user_id' => $patron->id]);
        $a = $c->articles()->create(['name' => 'Riz', 'sale_price' => 100, 'quantity' => 1]);
        $v = ['token' => (string) Str::uuid(), 'method' => 'especes', 'recu' => null, 'lignes' => [['article_id' => $a->id, 'quantity' => 3]]];
        $this->actingAs($patron)->postJson('/caisse', $v)->assertStatus(422)->assertJsonValidationErrors('operation');
        $hier = now()->subDay();
        $v['hors_ligne'] = $hier->toIso8601String();
        $this->postJson('/caisse', $v)->assertOk()->assertJsonStructure(['recu']);
        $this->postJson('/caisse', $v)->assertOk();
        $this->assertSame(1, Operation::count());
        $this->assertSame($hier->toDateString(), Operation::first()->date->toDateString());
        $this->assertEquals(-2, $a->refresh()->quantity);
    }

    public function test_note_du_comptable(): void
    {
        [$patron, $k] = [$this->compte('patron', 'admin'), $this->compte('kane', 'comptable')];
        $c = Company::create(['company_name' => 'Nour', 'admin_user_id' => $patron->id]);
        $this->actingAs($patron)->put('/comptable/avis', ['stars' => 5])->assertNotFound();
        $c->update(['comptable_user_id' => $k->id]);
        $this->put('/comptable/avis', ['stars' => 6])->assertSessionHasErrors('stars');
        $this->put('/comptable/avis', ['stars' => 5])->assertSessionHasNoErrors();
        $this->put('/comptable/avis', ['stars' => 4, 'comment' => 'Sérieux'])->assertSessionHasNoErrors();
        $this->assertSame([4], $k->avis()->pluck('stars')->all());
        $this->get('/comptable')->assertOk()->assertSee('4,0 / 5');
        $this->actingAs($k)->get('/travail')->assertOk()->assertSee('Sérieux');
    }

    public function test_client_venu_par_le_lien_du_comptable(): void
    {
        Mail::fake();
        $k = $this->compte('kane', 'comptable');
        $lien = $k->lienInvitation();
        $this->get($lien)->assertRedirect('/');
        $this->post('/register', ['activity' => 'boutique', 'username' => 'sidi', 'email' => 'sidi@example.com', 'password' => 'motdepasse', 'password_confirmation' => 'motdepasse'])->assertSessionHasNoErrors();
        $sidi = User::where('username', 'sidi')->sole();
        $this->assertSame($k->id, $sidi->referrer_id);
        $this->actingAs($sidi)->post('/create-company', ['company_name' => 'Nour', 'company_address' => 'NKC'])->assertRedirect('/espace');
        // Le comptable n'a pas l'accès tant que l'entreprise n'a pas accepté
        $this->assertNull(Company::sole()->comptable_user_id);
        $this->assertSame(['pending', 'comptable'], [WorkRequest::sole()->status, WorkRequest::sole()->sender]);
        $this->get('/espace')->assertOk()->assertSee('Voir sa demande');
        $this->actingAs($k)->get('/travail')->assertOk()->assertSee($lien);
    }
}
