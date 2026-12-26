<?php

namespace App\Http\Controllers;

use App\Services\Comptabilite;
use App\Support\Graphique;
use Illuminate\Http\Request;

class ComptableController extends Controller
{
    public function dashboard(Request $request, Comptabilite $comptabilite)
    {
        [$du, $au] = $this->periode($request);
        $company = $this->company($request);
        $etat = $comptabilite->resultat($company, $du, $au);
        $parts = fn ($lignes) => Graphique::parts($lignes->mapWithKeys(
            fn ($l) => [$l->compte->numero_compte.' '.$l->compte->nom => $l->montant]
        ));

        return view('comptable.dashboard', [
            'etat' => $etat,
            'du' => $du,
            'au' => $au,
            'mois' => Graphique::mois($du, $au),
            'parMois' => $comptabilite->parMois($company, $du, $au),
            'marge' => $etat->totalProduits > 0 ? (int) round($etat->resultat / $etat->totalProduits * 100) : null,
            'partsCharges' => $parts($etat->charges),
            'partsProduits' => $parts($etat->produits),
            'dernieres' => $company->journals()->withSum('entries', 'debit')
                ->whereDate('date', '>=', $du)->whereDate('date', '<=', $au)
                ->orderByDesc('date')->orderByDesc('id')->limit(5)->get(),
        ]);
    }
}
