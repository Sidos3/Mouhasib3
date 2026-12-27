<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Compte;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LangueTest extends TestCase
{
    use RefreshDatabase;

    public function test_tous_les_textes_ont_une_traduction_arabe(): void
    {
        $ar = json_decode(File::get(lang_path('ar.json')), true);
        $cles = [...Compte::TYPES, ...Compte::CLASSES, ...array_values(Journal::CODES)];
        foreach ([...File::allFiles(app_path()), ...File::allFiles(resource_path('views'))] as $f) {
            if (preg_match('#vendor|Notifications|auth/verify|passwords/confirm#', $f->getPathname())) {
                continue;
            }
            preg_match_all('/__\(\s*(?:"([^"$]+)"|\'((?:[^\'\\\\]|\\\\.)+)\')\s*[,)]/u', $f->getContents(), $m);
            array_push($cles, ...array_filter($m[1]), ...array_map('stripslashes', array_filter($m[2])));
        }
        $this->assertGreaterThan(100, count(array_unique($cles)));
        $this->assertSame([], array_values(array_filter(
            array_diff(array_unique($cles), array_keys($ar)),
            fn ($cle) => ! trans()->hasForLocale($cle, 'ar') // clés de groupe : auth.throttle
        )));
        foreach (['validation', 'auth', 'passwords'] as $g) {
            $this->assertSame([], array_diff(array_keys(trans($g, [], 'fr')), array_keys(trans($g, [], 'ar'))));
        }
    }

    public function test_aucun_texte_francais_ne_reste_sur_les_pages_arabes(): void
    {
        $u = fn ($n, $r) => tap(User::create(['username' => $n, 'email' => "$n@e.mr", 'password' => Hash::make('password'), 'role' => $r]))->forceFill(['is_confirmed' => true]);
        $admin = $u('مالك', 'admin');
        $admin->save();
        $c = Company::create(['company_name' => 'شركة', 'admin_user_id' => $admin->id]);
        $a = $c->comptes()->create(['numero_compte' => '512', 'nom' => 'البنك', 'type' => 'Actif', 'classe' => 5]);
        $b = $c->comptes()->create(['numero_compte' => '707', 'nom' => 'المبيعات', 'type' => 'Revenu', 'classe' => 7]);
        $j = $c->journals()->create(['date' => now(), 'libelle' => 'بيع', 'code_journal' => 'Vente']);
        $j->entries()->createMany([['compte_id' => $a->id, 'debit' => 5], ['compte_id' => $b->id, 'credit' => 5]]);

        $visiter = function (array $urls) {
            foreach ($urls as $url) {
                $html = $this->withCookie('locale', 'ar')->get($url)->assertOk()->assertSee('dir="rtl"', false)->getContent();
                preg_match_all('/(?:placeholder|aria-label)="([^"]+)"/', $html, $attributs);
                $texte = strip_tags(preg_replace('#<(style|script)\b.*?</\1>#s', '', $html)).' '.implode(' ', $attributs[1]);
                $texte = preg_replace('/\S+@\S+|Mouhasib\w*|Français|MRU|PDF|Excel|\bP:/u', '', html_entity_decode($texte));
                $this->assertDoesNotMatchRegularExpression('/\p{Latin}{2,}/u', $texte, $url);
            }
        };
        $visiter(['/', '/login', '/register?activite=pharmacie', '/password/reset', '/password/reset/abc']);
        $this->actingAs($admin);
        $visiter(['/admin/dashboard', '/journals', '/journals/create', "/journals/{$j->id}/edit", '/grand-livre', '/balance', '/compte-resultat', '/comptes', "/comptes/{$a->id}/edit", '/AdminService', '/comptable']);
        $k = tap($u('محاسب', 'comptable')->forceFill(['is_available' => true, 'is_confirmed' => true, 'city' => 'نواكشوط', 'experience' => 3]))->save();
        $visiter(['/comptable']);
        \App\Models\WorkRequest::envoyer($c, $k, 'entreprise', 'مرحبا');
        $visiter(['/comptable']);
        $this->actingAs($k);
        $visiter(['/travail']);
        $this->actingAs($admin);
        $g = app(\App\Services\Gestion::class);
        $lait = $c->articles()->create(['name' => 'حليب', 'sale_price' => 10, 'quantity' => 5, 'min_quantity' => 9, 'expires_at' => now()->addDay()]);
        $client = $c->contacts()->create(['type' => 'client', 'name' => 'سيدي', 'phone' => '22223333']);
        app()->setLocale('ar');
        $v = $g->vendre($c, $admin, ['token' => \Illuminate\Support\Str::uuid(), 'method' => 'especes', 'recu' => 1, 'contact_id' => $client->id, 'lignes' => [['article_id' => $lait->id, 'quantity' => 1]]]);
        $g->cloturer($c, $admin, 0);
        $visiter(['/espace', '/caisse', "/caisse/recus/{$v->id}", '/articles', '/articles/create', "/articles/{$lait->id}/edit", '/operations', '/achats/nouveau', '/depenses/nouvelle', '/contacts', '/contacts?type=fournisseur', "/contacts/{$client->id}", '/cloture', '/vendeurs', '/journals']);
        $f = tap($u('مورد', 'fournisseur'))->save();
        $p = $f->products()->create(['product_name' => 'أرز', 'price' => 5, 'quantity' => 2]);
        $this->actingAs($admin);
        $f->forceFill(['is_confirmed' => true])->save();
        $cmd = \App\Models\Commande::passer($c, $f, [$p->id => 1], \Illuminate\Support\Str::uuid(), null);
        $visiter(['/commandes', "/commandes/fournisseurs/{$f->id}"]);
        $cmd->accepter();
        $visiter(["/commandes/{$cmd->id}/reception"]);
        $this->actingAs($f);
        $visiter(['/fournisseur/commandes']);
        $visiter(['/fournisseur/dashboard', '/products/create', "/products/{$p->id}/edit"]);
        $this->actingAs(tap($u('مدير', 'superadmin'))->save());
        $visiter(['/superadmin/dashboard']);
        $this->actingAs(tap($u('زائر', 'user'))->save());
        $visiter(['/our-service', '/AdminService']);
    }

    public function test_choix_de_la_langue(): void
    {
        $this->get('/login', ['Accept-Language' => 'ar'])->assertSee('كلمة المرور');
        $this->get('/login', ['Accept-Language' => 'en'])->assertSee('Mot de passe');
        $this->from('/login')->get('/langue/ar')->assertRedirect('/login')->assertCookie('locale', 'ar');
        $this->get('/langue/xx')->assertNotFound();
        $this->withCookie('locale', 'ar')->post('/login', [])->assertSessionHasErrors(['username' => 'حقل اسم المستخدم مطلوب.']);
    }

    public function test_trop_de_tentatives_ne_bloque_que_le_compte_vise(): void
    {
        $this->withCookie('locale', 'ar')->from('/login');
        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', ['username' => 'ali', 'password' => 'x'])->assertSessionHasErrors('username');
        }
        $r = $this->post('/login', ['username' => 'ALI', 'password' => 'x'])->assertRedirect('/login');
        $this->assertStringContainsString('محاولات كثيرة', $r->getSession()->get('error'));
        $this->app['session']->flush();
        $this->post('/login', ['username' => 'sara', 'password' => 'x'])->assertSessionHasErrors('username')->assertSessionMissing('error');
        $this->post('/login', ['username' => ['x'], 'password' => 'x'])->assertStatus(302);
    }
}
