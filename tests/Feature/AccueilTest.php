<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AccueilTest extends TestCase
{
    use RefreshDatabase;

    private function inscrire(string $nom, array $plus)
    {
        return $this->post('/register', $plus + ['username' => $nom, 'email' => "$nom@example.com", 'phone_number' => $nom, 'password' => 'motdepasse', 'password_confirmation' => 'motdepasse']);
    }

    public function test_le_visiteur_decouvre_puis_choisit_puis_s_inscrit(): void
    {
        Mail::fake();
        $this->get('/')->assertOk()->assertSee('Quelle est votre activité ?')->assertSee('/register?activite=pharmacie', false);
        foreach (['/register', '/register?activite=xx', '/register?activite[]=1'] as $url) {
            $this->get($url)->assertRedirect('http://localhost#activites');
        }
        $this->get('/register?activite=pharmacie')->assertOk()->assertSee('Pharmacie');

        $this->inscrire('ali', [])->assertSessionHasErrors('activity');
        $this->inscrire('ali', ['activity' => 'pharmacie'])->assertRedirect('/login');
        $ali = User::where('username', 'ali')->first();
        $this->assertSame(['user', 'pharmacie'], [$ali->role, $ali->activity]);

        // Entreprise sans comptable, puis comptable ajouté plus tard
        $this->actingAs($ali)->get('/home')->assertRedirect('/AdminService');
        $this->get('/')->assertRedirect('/home');
        $this->post('/create-company', ['company_name' => 'Chifa', 'company_address' => 'NKC', 'activity' => 'cabinet'])->assertSessionHasErrors('activity');
        $this->post('/create-company', ['company_name' => 'Chifa', 'company_address' => 'NKC', 'fullname' => 'x'])->assertSessionHasErrors('email');
        $this->post('/create-company', ['company_name' => 'Chifa', 'company_address' => 'NKC'])->assertRedirect('/admin/dashboard');
        $c = Company::first();
        $this->assertSame(['pharmacie', null], [$c->activity, $c->comptable_user_id]);
        $this->get('/admin/dashboard')->assertOk()->assertSee('Trouver un comptable');
        $this->post('/comptable/ajouter', ['email' => 'c@example.com', 'fullname' => 'compta', 'phone_number' => '9'])->assertRedirect('/admin/dashboard');
        $this->assertSame('compta', $c->refresh()->comptable->username);
        $this->post('/comptable/ajouter', ['email' => 'd@example.com', 'fullname' => 'autre', 'phone_number' => '8'])->assertForbidden();
    }

    public function test_le_role_suit_l_activite_choisie(): void
    {
        Mail::fake();
        foreach (['cabinet' => 'comptable', 'fournisseur' => 'fournisseur', 'autre' => 'user'] as $activite => $role) {
            $this->inscrire($activite, ['activity' => $activite, 'role' => 'admin']);
            $this->assertSame($role, User::where('username', $activite)->value('role'));
        }
    }
}
