<?php

namespace App\Services;

use App\Models\Article;
use App\Models\CashClosing;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Operation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Opérations quotidiennes. Chacune met à jour le stock et crée une écriture équilibrée, dans une seule transaction.
 * L'entreprise est verrouillée : deux caisses ne peuvent ni vendre la même dernière unité, ni prendre le même numéro.
 */
class Gestion
{
    /**
     * Comptes utilisés, créés au besoin : numéro => [nom, type].
     * PROVISOIRE : numéros à faire valider par un comptable mauritanien.
     */
    public const COMPTES = [
        '108' => ['Compte du propriétaire', 'Capitaux propres'],
        '401' => ['Fournisseurs', 'Passif'],
        '411' => ['Clients', 'Actif'],
        '512' => ['Banque', 'Actif'],
        '517' => ['Paiement mobile', 'Actif'],
        '57' => ['Caisse', 'Actif'],
        '606' => ['Eau et électricité', 'Dépense'],
        '607' => ['Achats de marchandises', 'Dépense'],
        '613' => ['Loyer', 'Dépense'],
        '624' => ['Transport', 'Dépense'],
        '628' => ['Autres dépenses', 'Dépense'],
        '641' => ['Salaires', 'Dépense'],
        '658' => ['Manque de caisse', 'Dépense'],
        '707' => ['Ventes', 'Revenu'],
        '758' => ['Excédent de caisse', 'Revenu'],
    ];

    public const MOYENS = ['especes' => '57', 'mobile' => '517', 'banque' => '512'];

    /** Dépenses courantes proposées. */
    public const DEPENSES = ['613', '641', '606', '624', '628'];

    /** $d : token, lignes [[article_id, quantity]], recu (null = payé en totalité), method, contact_id */
    public function vendre(Company $company, User $user, array $d): Operation
    {
        return $this->operation($company, $user, 'vente', $d, function (Company $company) use ($d) {
            // Sans Internet, la marchandise est déjà partie : la vente est toujours acceptée, le stock peut devenir négatif.
            $dejaFaite = isset($d['hors_ligne']);
            $lignes = [];
            foreach (collect($d['lignes'])->groupBy('article_id') as $id => $groupe) {
                $article = $company->articles()->when(! $dejaFaite, fn ($q) => $q->where('active', true))->find($id) ?? $this->erreur(__('Un article n\'est plus disponible.'));
                $milli = $groupe->sum(fn ($l) => $this->milli($l['quantity']));
                if (! $dejaFaite && $article->track_stock && $this->milli($article->quantity) < $milli) {
                    $this->erreur(__('Stock insuffisant pour :article (reste :reste).', ['article' => $article->name, 'reste' => Article::qte($article->quantity)]));
                }
                $lignes[] = $this->ligne($article, $milli, Comptabilite::centimes($article->sale_price), Comptabilite::centimes($article->cost_price));
                $this->bouger($article, -$milli);
            }
            $total = array_sum(array_column($lignes, 'centimes'));
            $paye = isset($d['recu']) ? min($total, Comptabilite::centimes($d['recu'])) : $total;

            return [$total, $paye, $lignes, 'Vente', [
                [self::MOYENS[$d['method']], $paye, 0],
                ['411', $total - $paye, 0],
                ['707', 0, $total],
            ]];
        });
    }

    /** $d : token, lignes [[article_id, quantity, unit_price]], recu, method, contact_id, date */
    public function acheter(Company $company, User $user, array $d): Operation
    {
        return $this->operation($company, $user, 'achat', $d, function (Company $company) use ($d) {
            $lignes = [];
            foreach ($d['lignes'] as $l) {
                $article = $company->articles()->find($l['article_id']) ?? $this->erreur(__('Un article n\'est plus disponible.'));
                $prix = Comptabilite::centimes($l['unit_price']);
                $lignes[] = $this->ligne($article, $this->milli($l['quantity']), $prix, $prix);
                $this->bouger($article, $this->milli($l['quantity']));
                $article->update(['cost_price' => $prix / 100]);
            }
            $total = array_sum(array_column($lignes, 'centimes'));
            $paye = isset($d['recu']) ? min($total, Comptabilite::centimes($d['recu'])) : $total;

            return [$total, $paye, $lignes, 'Achat', [
                ['607', $total, 0],
                [self::MOYENS[$d['method']], 0, $paye],
                ['401', 0, $total - $paye],
            ]];
        });
    }

    public function depenser(Company $company, User $user, array $d): Operation
    {
        $total = Comptabilite::centimes($d['montant']);

        return $this->operation($company, $user, 'depense', $d, fn () => [$total, $total, [], 'General', [
            [$d['compte'], $total, 0],
            [self::MOYENS[$d['method']], 0, $total],
        ]]);
    }

    /** Dette d'avant le programme (carnet papier) : ni vente ni achat, donc sans effet sur le résultat. */
    public function reprendreDette(Contact $contact, User $user, array $d): Operation
    {
        $total = Comptabilite::centimes($d['montant']);

        return $this->operation($contact->company, $user, 'ancienne', ['contact_id' => $contact->id, 'method' => 'especes'] + $d, fn () => [$total, 0, [], 'General',
            $contact->type === 'client' ? [['411', $total, 0], ['108', 0, $total]] : [['108', $total, 0], ['401', 0, $total]],
        ]);
    }

    /** Un client rembourse sa dette, ou l'entreprise paie son fournisseur. */
    public function payer(Contact $contact, User $user, array $d): Operation
    {
        $client = $contact->type === 'client';
        $total = Comptabilite::centimes($d['montant']);

        return $this->operation($contact->company, $user, $client ? 'encaissement' : 'reglement', $d + ['contact_id' => $contact->id],
            function () use ($contact, $client, $total, $d) {
                if ($total > $contact->dette()) {
                    $this->erreur(__('Le montant dépasse la dette.'));
                }
                $argent = self::MOYENS[$d['method']];

                return [$total, $total, [], $client ? 'Vente' : 'Achat', $client
                    ? [[$argent, $total, 0], ['411', 0, $total]]
                    : [['401', $total, 0], [$argent, 0, $total]]];
            });
    }

    /** Annule par une écriture inverse : rien n'est effacé. */
    public function annuler(Operation $operation, User $user): void
    {
        DB::transaction(function () use ($operation, $user) {
            $company = Company::lockForUpdate()->findOrFail($operation->company_id);
            $operation->refresh();
            if ($operation->cancelled_at) {
                $this->erreur(__('Cette opération est déjà annulée.'));
            }

            $operation->update(['cancelled_at' => now()]);
            if ($operation->contact && in_array($operation->type, ['vente', 'achat', 'ancienne']) && $operation->contact->dette() < 0) {
                $this->erreur(__('Annulez d\'abord les paiements de cette dette.'));
            }

            $sens = $operation->type === 'achat' ? -1 : 1;
            foreach ($operation->lines()->where('stocked', true)->get() as $l) {
                if ($article = $company->articles()->find($l->article_id)) {
                    $milli = $this->milli($l->quantity);
                    if ($sens < 0 && $this->milli($article->quantity) < $milli) {
                        $this->erreur(__('Stock insuffisant pour :article (reste :reste).', ['article' => $article->name, 'reste' => Article::qte($article->quantity)]));
                    }
                    $this->bouger($article, $sens * $milli);
                }
            }

            $origine = $company->journals()->with('entries')->find($operation->journal_id);
            $inverse = $company->journals()->create([
                'date' => now()->toDateString(), 'libelle' => __('Annulation').' : '.$origine->libelle,
                'code_journal' => $origine->code_journal, 'user_id' => $user->id, 'automatic' => true,
            ]);
            $inverse->entries()->createMany($origine->entries->map(fn ($e) => [
                'compte_id' => $e->compte_id, 'debit' => $e->credit, 'credit' => $e->debit,
            ])->all());
        });
    }

    /** L'argent attendu dans la caisse est le solde du compte de caisse, en centimes. */
    public function caisse(Company $company): int
    {
        $t = DB::table('entries')->join('comptes', 'comptes.id', '=', 'entries.compte_id')
            ->where('comptes.company_id', $company->id)->where('comptes.numero_compte', self::MOYENS['especes'])
            ->selectRaw('SUM(debit) as d, SUM(credit) as c')->first();

        return Comptabilite::centimes($t->d) - Comptabilite::centimes($t->c);
    }

    /**
     * Clôture : l'écart entre l'argent compté et attendu est enregistré, puis ce qui sort de la caisse.
     * À la première clôture, l'excédent est l'argent que le propriétaire avait déjà en caisse, pas un gain.
     */
    public function cloturer(Company $company, User $user, $compte, $depot = 0, $retrait = 0, ?string $note = null): CashClosing
    {
        return DB::transaction(function () use ($company, $user, $compte, $depot, $retrait, $note) {
            $company = Company::lockForUpdate()->findOrFail($company->id);
            [$attendu, $compte, $depot] = [$this->caisse($company), Comptabilite::centimes($compte), Comptabilite::centimes($depot)];
            $retrait = Comptabilite::centimes($retrait);
            if ($depot + $retrait > $compte) {
                $this->erreur(__('L\'argent sorti dépasse l\'argent compté.'));
            }

            $ecart = $compte - $attendu;
            if ($ecart) {
                $this->ecrire($company, $user, now()->toDateString(), 'General', __('Écart de caisse'), $ecart > 0
                    ? [['57', $ecart, 0], [$company->closings()->exists() ? '758' : '108', 0, $ecart]]
                    : [['658', -$ecart, 0], ['57', 0, -$ecart]]);
            }
            if ($depot) {
                $this->ecrire($company, $user, now()->toDateString(), 'Banque', __('Dépôt en banque'), [['512', $depot, 0], ['57', 0, $depot]]);
            }

            if ($retrait) {
                $this->ecrire($company, $user, now()->toDateString(), 'General', __('Retrait du propriétaire'), [['108', $retrait, 0], ['57', 0, $retrait]]);
            }

            return $company->closings()->create([
                'user_id' => $user->id, 'expected' => $attendu / 100, 'counted' => $compte / 100, 'deposited' => $depot / 100, 'withdrawn' => $retrait / 100, 'note' => $note,
            ]);
        });
    }

    private function operation(Company $company, User $user, string $type, array $d, callable $calcul): Operation
    {
        return DB::transaction(function () use ($company, $user, $type, $d, $calcul) {
            $company = Company::lockForUpdate()->findOrFail($company->id);
            if ($deja = $company->operations()->where('token', $d['token'])->first()) {
                return $deja; // même formulaire envoyé deux fois
            }

            [$total, $paye, $lignes, $code, $ecriture] = $calcul($company);
            if ($total <= 0) {
                $this->erreur(__('Le total doit être supérieur à zéro.'));
            }
            if ($paye < $total && empty($d['contact_id'])) {
                $this->erreur(__('Pour une vente ou un achat à crédit, choisissez la personne.'));
            }

            $numero = (int) $company->operations()->max('number') + 1;
            $date = $d['date'] ?? now()->toDateString();
            $libelle = __(Operation::TYPES[$type]).' '.__('n°')." $numero".(empty($d['note']) ? '' : ' · '.$d['note']);
            $journal = $this->ecrire($company, $user, $date, $code, mb_substr($libelle, 0, 255), $ecriture);

            $operation = $company->operations()->create([
                'user_id' => $user->id, 'contact_id' => $d['contact_id'] ?? null, 'journal_id' => $journal->id, 'type' => $type,
                'number' => $numero, 'date' => $date, 'total' => $total / 100, 'paid' => $paye / 100,
                'method' => $d['method'], 'note' => $d['note'] ?? null, 'token' => $d['token'],
            ]);
            $operation->lines()->createMany(array_map(fn ($l) => array_diff_key($l, ['centimes' => 0]), $lignes));

            return $operation;
        });
    }

    /** $lignes : [[numéro de compte, débit, crédit]] en centimes ; les lignes nulles sont ignorées. */
    private function ecrire(Company $company, User $user, string $date, string $code, string $libelle, array $lignes)
    {
        $lignes = array_filter($lignes, fn ($l) => $l[1] || $l[2]);
        if (array_sum(array_column($lignes, 1)) !== array_sum(array_column($lignes, 2))) {
            throw new \LogicException('Écriture déséquilibrée');
        }

        $journal = $company->journals()->create(['date' => $date, 'libelle' => $libelle, 'code_journal' => $code, 'user_id' => $user->id, 'automatic' => true]);
        foreach ($lignes as [$numero, $debit, $credit]) {
            [$nom, $type] = self::COMPTES[$numero];
            $compte = $company->comptes()->firstOrCreate(['numero_compte' => $numero], ['nom' => __($nom), 'type' => $type, 'classe' => (int) $numero[0]]);
            $journal->entries()->create(['compte_id' => $compte->id, 'debit' => $debit / 100, 'credit' => $credit / 100]);
        }

        return $journal;
    }

    private function ligne(Article $article, int $milli, int $prix, int $cout): array
    {
        $centimes = (int) round($prix * $milli / 1000);

        return [
            'article_id' => $article->id, 'name' => $article->name, 'quantity' => $milli / 1000, 'unit_price' => $prix / 100,
            'unit_cost' => $cout / 100, 'stocked' => $article->track_stock, 'total' => $centimes / 100, 'centimes' => $centimes,
        ];
    }

    private function bouger(Article $article, int $milli): void
    {
        if ($article->track_stock) {
            $article->update(['quantity' => ($this->milli($article->quantity) + $milli) / 1000]);
        }
    }

    private function milli($quantite): int
    {
        return (int) round(((float) $quantite) * 1000);
    }

    private function erreur(string $message): never
    {
        throw ValidationException::withMessages(['operation' => $message]);
    }
}
