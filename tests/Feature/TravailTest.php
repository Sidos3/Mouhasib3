<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use App\Models\WorkRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TravailTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $nom, string $role, array $plus = []): User
    {
        $u = User::create(['username' => $nom, 'email' => "$nom@example.com", 'phone_number' => "tel-$nom", 'password' => 'x', 'role' => $role] + $plus);
        $u->forceFill(['is_confirmed' => true])->save();

        return $u;
    }

    private function entreprise(string $nom, bool $cherche = false): Company
    {
        return Company::create(['company_name' => $nom, 'admin_user_id' => $this->user("patron$nom", 'admin')->id, 'seeks_accountant' => $cherche]);
    }

    public function test_une_entreprise_propose_et_le_comptable_accepte(): void
    {
        $c = $this->entreprise('A');
        $sidi = $this->user('sidi', 'comptable');
        $this->actingAs($sidi)->get('/home')->assertRedirect('/comptable/dashboard');
        $this->get('/comptable/dashboard')->assertRedirect('/travail');
        $this->put('/travail/profil', ['is_available' => 1])->assertSessionHasErrors('city');

        // Profil caché : ni visible, ni joignable
        $this->actingAs($c->admin)->get('/comptable')->assertOk()->assertDontSee('sidi');
        $this->post("/comptable/offres/{$sidi->id}")->assertNotFound();

        $this->actingAs($sidi)->put('/travail/profil', ['is_available' => 1, 'city' => 'Nouadhibou', 'experience' => 4])->assertSessionHasNoErrors();
        $this->actingAs($c->admin)->get('/comptable')->assertSee('sidi')->assertDontSee('sidi@example.com')->assertDontSee('tel-sidi');
        $this->get('/comptable?ville=Rosso')->assertDontSee('sidi');
        $this->post("/comptable/offres/{$sidi->id}", ['message' => 'Bonjour'])->assertSessionHasNoErrors();
        $this->post("/comptable/offres/{$sidi->id}")->assertSessionHasErrors('demande');

        $id = WorkRequest::value('id');
        $this->actingAs($this->user('autre', 'comptable'))->post("/travail/offres/$id", ['reponse' => 'accepter'])->assertNotFound();
        // L'entreprise ne peut pas accepter à la place du comptable
        $this->actingAs($c->admin)->post("/comptable/candidatures/$id", ['reponse' => 'accepter'])->assertNotFound();
        $this->assertNull($c->refresh()->comptable_user_id);

        $this->actingAs($sidi)->get('/travail')->assertSee('Bonjour');
        $this->post("/travail/offres/$id", ['reponse' => 'accepter'])->assertSessionHasNoErrors();
        $this->get('/journals')->assertOk();
        $this->actingAs($c->admin)->get('/comptable')->assertSee('sidi@example.com');

        // Fin de collaboration : accès coupé, nouvelle offre possible
        $this->delete('/comptable')->assertRedirect('/comptable');
        $this->actingAs($sidi)->get('/journals')->assertRedirect('/travail');
        $this->actingAs($c->admin)->post("/comptable/offres/{$sidi->id}")->assertSessionHasNoErrors();
    }

    public function test_un_comptable_postule_et_l_entreprise_choisit(): void
    {
        $c = $this->entreprise('A', true);
        $cachee = $this->entreprise('Secret');
        [$a, $b] = [$this->user('ali', 'comptable'), $this->user('brahim', 'comptable')];
        $this->actingAs($a)->get('/travail')->assertSee('A')->assertDontSee('Secret');
        $this->post("/travail/entreprises/{$cachee->id}")->assertNotFound();
        foreach ([$a, $b] as $x) {
            $this->actingAs($x)->post("/travail/entreprises/{$c->id}")->assertSessionHasNoErrors();
        }
        [$da, $db] = [WorkRequest::where('comptable_user_id', $a->id)->first(), WorkRequest::where('comptable_user_id', $b->id)->first()];

        // Une autre entreprise, ou le candidat lui-même, ne peut pas répondre
        $this->actingAs($cachee->admin)->post("/comptable/candidatures/{$da->id}", ['reponse' => 'accepter'])->assertNotFound();
        $this->actingAs($a)->post("/travail/offres/{$da->id}", ['reponse' => 'accepter'])->assertNotFound();

        $this->actingAs($c->admin)->post("/comptable/candidatures/{$da->id}", ['reponse' => 'refuser'])->assertSessionHasNoErrors();
        $this->actingAs($a)->post("/travail/entreprises/{$c->id}")->assertSessionHasErrors('demande');
        $this->actingAs($c->admin)->post("/comptable/candidatures/{$db->id}", ['reponse' => 'accepter'])->assertSessionHasNoErrors();
        $this->assertSame([$b->id, false], [$c->refresh()->comptable_user_id, $c->seeks_accountant]);
    }

    public function test_choisir_un_comptable_clot_les_autres_demandes(): void
    {
        $c = $this->entreprise('A', true);
        [$a, $b] = [$this->user('ali', 'comptable'), $this->user('brahim', 'comptable')];
        WorkRequest::envoyer($c, $a, 'comptable', null);
        WorkRequest::envoyer($c, $b, 'entreprise', null);
        $this->actingAs($c->admin)->post('/comptable/candidatures/'.WorkRequest::where('comptable_user_id', $a->id)->value('id'), ['reponse' => 'accepter']);
        $offre = WorkRequest::where('comptable_user_id', $b->id)->first();
        $this->assertSame('closed', $offre->status);
        $this->actingAs($b)->post("/travail/offres/{$offre->id}", ['reponse' => 'accepter'])->assertSessionHasErrors('demande');
        $this->assertSame($a->id, $c->refresh()->comptable_user_id);
    }

    public function test_acces_par_role(): void
    {
        $c = $this->entreprise('A');
        $this->actingAs($c->admin)->get('/travail')->assertForbidden();
        $k = $this->user('k', 'comptable');
        $c->update(['comptable_user_id' => $k->id]);
        $this->actingAs($k)->get('/comptable')->assertForbidden();
        $this->delete('/comptable')->assertForbidden();
    }
}
