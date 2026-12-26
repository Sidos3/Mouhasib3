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

    private function user(string $nom, string $role = 'user'): User
    {
        $u = User::create(['username' => $nom, 'email' => "$nom@example.com", 'password' => Hash::make('password'), 'role' => $role]);
        $u->forceFill(['is_confirmed' => true])->save();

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
        $this->connexion('ali')->assertRedirect('/our-service');
        $this->get('/fournisseur/dashboard')->assertRedirect('/home');
        $this->post('/products', self::RIZ)->assertRedirect('/home');
        $this->assertSame(0, Product::count());

        $this->post('/our-service', ['activity' => 'fournisseur'])->assertRedirect('/home');
        $this->connexion('ali')->assertRedirect('/fournisseur/dashboard');
    }

    public function test_un_fournisseur_ne_peut_pas_creer_d_entreprise(): void
    {
        $this->actingAs($this->user('ali', 'fournisseur'));
        $this->get('/fournisseur/dashboard')->assertOk()->assertDontSee('entreprise')->assertDontSee('Grand livre');
        foreach (['/AdminService', '/our-service'] as $url) {
            $this->get($url)->assertRedirect('/home');
        }
        $this->get('/journals')->assertRedirect('/fournisseur/dashboard');
        $this->post('/create-company', [
            'company_name' => 'X', 'company_address' => 'Y', 'email' => 'c@example.com', 'fullname' => 'c', 'phone_number' => '1',
        ])->assertForbidden();
        $this->assertSame(0, Company::count());
    }

    public function test_un_administrateur_ne_devient_pas_fournisseur(): void
    {
        $u = $this->user('admin1', 'admin');
        Company::create(['company_name' => 'A', 'admin_user_id' => $u->id]);
        $this->actingAs($u)->post('/our-service', ['activity' => 'fournisseur'])->assertForbidden();
        $this->get('/fournisseur/dashboard')->assertRedirect('/home');
        $this->get('/admin/dashboard')->assertOk()->assertDontSee('ournisseur');
    }

    public function test_gestion_des_produits(): void
    {
        $this->actingAs($this->user('ali', 'fournisseur'));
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
        $p = $this->user('ali', 'fournisseur')->products()->create(self::RIZ);
        $this->actingAs($this->user('sara', 'fournisseur'));
        $this->get('/fournisseur/dashboard')->assertDontSee('Riz');
        $this->get("/products/{$p->id}/edit")->assertNotFound();
        $this->put("/products/{$p->id}", self::RIZ)->assertNotFound();
        $this->delete("/products/{$p->id}")->assertNotFound();
        $this->assertSame(1, Product::count());
    }

    public function test_acces(): void
    {
        $this->get('/fournisseur/dashboard')->assertRedirect('/login');
        $this->actingAs($this->user('c', 'comptable'))->post('/our-service', ['activity' => 'fournisseur'])->assertForbidden();
    }
}
