<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use App\Support\Graphique;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GraphiqueTest extends TestCase
{
    use RefreshDatabase;

    public function test_les_petites_parts_sont_regroupees(): void
    {
        $parts = Graphique::parts(['a' => 1, 'b' => 50, 'c' => 20, 'd' => 10, 'e' => 5, 'f' => 2, 'nul' => 0, 'negatif' => -4]);
        $this->assertSame([50, 20, 10, 5, 3], array_column($parts, 'valeur'));
        $this->assertSame('Autres', $parts[4]['label']);
        $this->assertSame([], Graphique::parts([]));
    }

    public function test_les_mois_et_le_plafond(): void
    {
        $this->assertSame(['2026-01', '2026-02', '2026-03'], Graphique::mois('2026-01-31', '2026-03-01')->keys()->all());
        $longue = Graphique::mois('2020-01-01', '2026-12-31')->keys();
        $this->assertSame(['2026-01', '2026-12', 12], [$longue->first(), $longue->last(), $longue->count()]);
        foreach ([0 => 2, 3 => 4, 10 => 10, 11 => 20, 950 => 1000, 4100 => 6000] as $max => $attendu) {
            $this->assertSame($attendu, Graphique::plafond($max));
        }
    }

    public function test_les_chiffres_du_tableau_de_bord_viennent_des_ecritures(): void
    {
        $u = User::create(['username' => 'p', 'email' => 'p@example.com', 'password' => 'x', 'role' => 'admin']);
        foreach (['A', 'B'] as $nom) { // B ne doit pas se mélanger à A
            $c = Company::create(['company_name' => $nom, 'admin_user_id' => $u->id]);
            $compte = fn ($n, $t, $cl) => $c->comptes()->create(['numero_compte' => $n, 'nom' => $n, 'type' => $t, 'classe' => $cl])->id;
            [$banque, $vente, $loyer] = [$compte('512', 'Actif', 5), $compte('707', 'Revenu', 7), $compte('613', 'Dépense', 6)];
            foreach ([['2026-01-10', $banque, $vente, 1000], ['2026-01-20', $banque, $vente, 500], ['2026-03-05', $loyer, $banque, 300]] as [$date, $d, $cr, $m]) {
                $j = $c->journals()->create(['date' => $date, 'libelle' => 'x', 'code_journal' => 'Vente']);
                $j->entries()->createMany([['compte_id' => $d, 'debit' => $m], ['compte_id' => $cr, 'credit' => $m]]);
            }
        }
        $page = $this->actingAs($u)->get('/admin/dashboard?du=2026-01-01&au=2026-12-31')->assertOk();
        $this->assertEquals(['produits' => ['2026-01' => 150000], 'charges' => ['2026-03' => 30000]], $page->viewData('parMois'));
        $this->assertSame(80, $page->viewData('marge'));
        $this->assertSame(30000, $page->viewData('partsCharges')[0]['valeur']);
        $this->assertCount(3, $page->viewData('dernieres'));
        $this->get('/admin/dashboard?du=2025-01-01&au=2025-12-31')->assertOk()->assertSee('Pas encore de données.');
    }
}
