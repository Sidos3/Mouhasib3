<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FournisseurTest extends TestCase
{
    use RefreshDatabase;

    private const RIZ = ['product_name' => 'Riz', 'product_type' => 'Alimentation', 'price' => '100.50', 'quantity' => 3];

    private function user(string $nom, string $role = 'user', bool $fournisseur = false): User
    {
        $u = User::create(['username' => $nom, 'email' => "$nom@example.com", 'password' => Hash::make('password'), 'role' => $role]);
        $u->forceFill(['is_confirmed' => true, 'is_supplier' => $fournisseur])->save();

        return $u;
    }

    private function connexion(string $nom)
    {
        if (auth()->check()) {
            $this->post('/logout');
        }
        $this->post('/login', ['username' => $nom, 'password' => 'password'])->assertRedirect('/home');

        return $this->get('/home');
    }

    public function test_un_fournisseur_revient_a_son_tableau_de_bord(): void
    {
        $this->user('ali');
        $this->connexion('ali')->assertOk(); // pas encore d'espace : accueil
        $this->get('/fournisseur/dashboard')->assertRedirect('/home');
        $this->post('/products', self::RIZ)->assertRedirect('/home');
        $this->assertSame(0, Product::count());

        $this->post('/fournisseur/activer')->assertRedirect('/fournisseur/dashboard');
        $this->connexion('ali')->assertRedirect('/fournisseur/dashboard');
    }

    public function test_avec_deux_espaces_on_revient_au_dernier_utilise(): void
    {
        $u = $this->user('ali', 'admin', true);
        Company::create(['company_name' => 'A', 'admin_user_id' => $u->id]);

        $this->connexion('ali')->assertRedirect('/admin/dashboard');
        $this->get('/admin/dashboard')->assertOk()->assertSee('Espace fournisseur');
        $this->get('/fournisseur/dashboard')->assertOk()->assertSee('Espace entreprise')->assertDontSee('Grand livre');
        $this->connexion('ali')->assertRedirect('/fournisseur/dashboard');
        $this->get('/journals')->assertOk();
        $this->connexion('ali')->assertRedirect('/admin/dashboard');
    }

    public function test_gestion_des_produits(): void
    {
        $this->actingAs($this->user('ali', 'user', true));
        $this->post('/products', self::RIZ)->assertRedirect('/fournisseur/dashboard')->assertSessionHasNoErrors();
        $this->post('/products', ['product_name' => 'Sucre', 'price' => 10, 'quantity' => 0])->assertSessionHasNoErrors();
        $page = $this->get('/fournisseur/dashboard')->assertSee('Riz');
        $this->assertSame([2, 1, 30150], [$page->viewData('nombre'), $page->viewData('ruptures'), $page->viewData('valeur')]);

        $id = Product::where('product_name', 'Riz')->value('id');
        $this->get("/products/$id/edit")->assertOk();
        $this->put("/products/$id", ['price' => '200'] + self::RIZ)->assertSessionHasNoErrors();
        $this->assertEquals(200, Product::find($id)->price);
        foreach ([['price' => '-1'], ['price' => '1.005'], ['quantity' => '1.5'], ['quantity' => '-2'], ['product_name' => '']] as $faux) {
            $this->post('/products', $faux + self::RIZ)->assertSessionHasErrors(array_key_first($faux));
        }
        $this->delete("/products/$id");
        $this->assertSame(1, Product::count());
    }

    public function test_un_fournisseur_ne_touche_pas_aux_produits_d_un_autre(): void
    {
        $p = $this->user('ali', 'user', true)->products()->create(self::RIZ);
        $this->actingAs($this->user('sara', 'user', true));
        $this->get('/fournisseur/dashboard')->assertDontSee('Riz');
        $this->get("/products/{$p->id}/edit")->assertNotFound();
        $this->put("/products/{$p->id}", self::RIZ)->assertNotFound();
        $this->delete("/products/{$p->id}")->assertNotFound();
        $this->assertSame(1, Product::count());
    }

    public function test_acces(): void
    {
        $this->get('/fournisseur/dashboard')->assertRedirect('/login');
        $this->actingAs($this->user('c', 'comptable'))->post('/fournisseur/activer')->assertForbidden();
    }
}
