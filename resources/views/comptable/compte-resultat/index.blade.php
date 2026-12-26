@extends('layouts.compta')
@section('title', __("Compte de résultat"))
@section('content')
    <div class="titre"><h1>{{ __("Compte de résultat") }}</h1></div>
    <x-periode :du="$du" :au="$au" />
    @foreach ([['Produits', $etat->produits, $etat->totalProduits], ['Charges', $etat->charges, $etat->totalCharges]] as [$titre, $lignes, $total])
        <div class="tableau">
            <table>
                <thead><tr><th>{{ __($titre) }}</th><th class="num">{{ __("Montant") }}</th></tr></thead>
                <tbody>
                @forelse ($lignes as $l)
                    <tr><td>{{ $l->compte->numero_compte }} – {{ $l->compte->nom }}</td><td class="num"><x-montant :centimes="$l->montant" zero /></td></tr>
                @empty
                    <tr><td colspan="2" class="vide">{{ __("Aucun mouvement.") }}</td></tr>
                @endforelse
                </tbody>
                <tfoot><tr><td>{{ __('Total '.strtolower($titre)) }}</td><td class="num"><x-montant :centimes="$total" zero /></td></tr></tfoot>
            </table>
        </div>
    @endforeach
    <div class="carte"><span>{{ $etat->resultat < 0 ? __('Perte de la période (MRU)') : __('Bénéfice de la période (MRU)') }}</span>
        <strong @class(['negatif' => $etat->resultat < 0, 'positif' => $etat->resultat > 0])><x-montant :centimes="abs($etat->resultat)" zero /></strong></div>
@endsection
