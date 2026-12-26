<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Entry;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Tous les états sont calculés à partir des écritures.
 * Les montants circulent en centimes (entiers) pour éviter les erreurs d'arrondi.
 */
class Comptabilite
{
    public static function centimes($montant): int
    {
        return (int) round(((float) $montant) * 100);
    }

    /** Balance : solde initial, mouvements de la période et solde final par compte. */
    public function balance(Company $company, string $du, string $au): Collection
    {
        $avant = $this->totaux($company, null, $du);
        $periode = $this->totaux($company, $du, $au);

        return $company->comptes()->orderBy('numero_compte')->get()
            ->map(function ($compte) use ($avant, $periode) {
                $initial = $avant->get($compte->id);
                $mouvement = $periode->get($compte->id);
                $soldeInitial = $initial ? $initial['debit'] - $initial['credit'] : 0;
                $debit = $mouvement['debit'] ?? 0;
                $credit = $mouvement['credit'] ?? 0;

                return (object) [
                    'compte' => $compte,
                    'initial' => $soldeInitial,
                    'debit' => $debit,
                    'credit' => $credit,
                    'solde' => $soldeInitial + $debit - $credit,
                ];
            })
            ->filter(fn ($l) => $l->initial || $l->debit || $l->credit)
            ->values();
    }

    /** Grand livre : les lignes de la balance, avec le détail et le solde progressif. */
    public function grandLivre(Company $company, string $du, string $au): Collection
    {
        $entries = Entry::query()
            ->join('journals', 'journals.id', '=', 'entries.journal_id')
            ->where('journals.company_id', $company->id)
            ->whereDate('journals.date', '>=', $du)
            ->whereDate('journals.date', '<=', $au)
            ->orderBy('journals.date')->orderBy('journals.id')->orderBy('entries.id')
            ->get(['entries.*', 'journals.date', 'journals.libelle', 'journals.code_journal'])
            ->groupBy('compte_id');

        return $this->balance($company, $du, $au)->map(function ($ligne) use ($entries) {
            $solde = $ligne->initial;
            $ligne->details = $entries->get($ligne->compte->id, collect())->map(function ($e) use (&$solde) {
                $debit = self::centimes($e->debit);
                $credit = self::centimes($e->credit);
                $solde += $debit - $credit;

                return (object) [
                    'date' => substr($e->date, 0, 10),
                    'libelle' => $e->libelle,
                    'code_journal' => $e->code_journal,
                    'debit' => $debit,
                    'credit' => $credit,
                    'solde' => $solde,
                ];
            });

            return $ligne;
        });
    }

    /** Compte de résultat : classe 6 (charges) et classe 7 (produits) de la période. */
    public function resultat(Company $company, string $du, string $au): object
    {
        $lignes = $this->balance($company, $du, $au);
        $charges = $lignes->filter(fn ($l) => $l->compte->classe === 6 && ($l->debit || $l->credit))
            ->map(fn ($l) => (object) ['compte' => $l->compte, 'montant' => $l->debit - $l->credit])->values();
        $produits = $lignes->filter(fn ($l) => $l->compte->classe === 7 && ($l->debit || $l->credit))
            ->map(fn ($l) => (object) ['compte' => $l->compte, 'montant' => $l->credit - $l->debit])->values();

        return (object) [
            'charges' => $charges,
            'produits' => $produits,
            'totalCharges' => $charges->sum('montant'),
            'totalProduits' => $produits->sum('montant'),
            'resultat' => $produits->sum('montant') - $charges->sum('montant'),
            // Trésorerie = solde de la classe 5 à la fin de la période.
            'tresorerie' => $lignes->filter(fn ($l) => $l->compte->classe === 5)->sum('solde'),
        ];
    }

    /** Produits et charges par mois (« AAAA-MM » => centimes). */
    public function parMois(Company $company, string $du, string $au): array
    {
        $mois = ['produits' => [], 'charges' => []];
        $lignes = DB::table('entries')
            ->join('journals', 'journals.id', '=', 'entries.journal_id')
            ->join('comptes', 'comptes.id', '=', 'entries.compte_id')
            ->where('journals.company_id', $company->id)
            ->whereDate('journals.date', '>=', $du)->whereDate('journals.date', '<=', $au)
            ->whereIn('comptes.classe', [6, 7])
            ->groupBy('journals.date', 'comptes.classe')
            ->selectRaw('journals.date, comptes.classe, SUM(entries.debit) as debit, SUM(entries.credit) as credit')
            ->get();

        foreach ($lignes as $l) {
            [$type, $signe] = (int) $l->classe === 7 ? ['produits', -1] : ['charges', 1];
            $cle = substr($l->date, 0, 7);
            $mois[$type][$cle] = ($mois[$type][$cle] ?? 0) + $signe * (self::centimes($l->debit) - self::centimes($l->credit));
        }

        return $mois;
    }

    /** $du null : tout ce qui précède strictement $au. Sinon : bornes incluses. */
    private function totaux(Company $company, ?string $du, string $au): Collection
    {
        return DB::table('entries')
            ->join('journals', 'journals.id', '=', 'entries.journal_id')
            ->where('journals.company_id', $company->id)
            ->when($du,
                fn ($q) => $q->whereDate('journals.date', '>=', $du)->whereDate('journals.date', '<=', $au),
                fn ($q) => $q->whereDate('journals.date', '<', $au))
            ->groupBy('entries.compte_id')
            ->selectRaw('entries.compte_id, SUM(entries.debit) as debit, SUM(entries.credit) as credit')
            ->get()
            ->mapWithKeys(fn ($t) => [$t->compte_id => [
                'debit' => self::centimes($t->debit),
                'credit' => self::centimes($t->credit),
            ]]);
    }
}
