<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $nom, string $role): User
    {
        return User::create(['username' => $nom, 'email' => "$nom@example.com", 'password' => 'x', 'role' => $role]);
    }

    public function test_il_voit_tous_les_comptes_et_peut_filtrer(): void
    {
        $chef = $this->user('chef', 'superadmin');
        $patron = $this->user('patron', 'admin');
        $compta = $this->user('compta', 'comptable');
        $this->user('mourid', 'fournisseur')->products()->create(['product_name' => 'Riz', 'price' => 1, 'quantity' => 1]);
        $this->user('nouveau', 'user');
        Company::create(['company_name' => 'Boutique Nour', 'admin_user_id' => $patron->id, 'comptable_user_id' => $compta->id]);

        $noms = fn (string $url) => $this->get($url)->assertOk()->viewData('users')->pluck('username')->sort()->values()->all();
        $this->actingAs($chef);
        $this->get('/home')->assertRedirect('/superadmin/dashboard');
        $this->assertSame(['chef', 'compta', 'mourid', 'nouveau', 'patron'], $noms('/superadmin/dashboard'));
        $this->get('/superadmin/dashboard')->assertSee('Boutique Nour')->assertSee('Nombre de produits : 1');
        $this->assertSame(['mourid'], $noms('/superadmin/dashboard?role=fournisseur'));
        $this->assertSame(['patron'], $noms('/superadmin/dashboard?q=PATRON@'));
        $this->assertSame([], $noms('/superadmin/dashboard?q=patron&role=comptable'));
        $this->assertCount(5, $noms('/superadmin/dashboard?role=xx&q[]=1'));
    }

    public function test_les_autres_roles_n_y_ont_pas_acces(): void
    {
        $this->get('/superadmin/dashboard')->assertRedirect('/login');
        foreach (['admin', 'comptable', 'fournisseur', 'user'] as $role) {
            $this->actingAs($this->user($role, $role))->get('/superadmin/dashboard')->assertForbidden();
        }
    }

    public function test_le_role_s_obtient_seulement_par_la_commande(): void
    {
        $this->post('/register', ['username' => 'pirate', 'email' => 'p@example.com', 'password' => 'password1', 'password_confirmation' => 'password1', 'role' => 'superadmin', 'activity' => 'boutique']);
        $this->assertSame('user', User::where('username', 'pirate')->first()->role);

        $moi = $this->user('moi', 'user');
        $this->artisan('superadmin:make', ['username' => 'moi'])->assertSuccessful();
        $this->assertSame('superadmin', $moi->refresh()->role);
        $this->assertTrue($moi->is_confirmed);

        $this->user('patron', 'admin');
        $this->artisan('superadmin:make', ['username' => 'patron'])->assertFailed();
        $this->artisan('superadmin:make', ['username' => 'inconnu'])->assertFailed();
    }
}
