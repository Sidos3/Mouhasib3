@extends('layouts.compta')
@section('title', __("Balance"))
@section('content')
    <div class="titre"><h1>{{ __("Balance des comptes") }}</h1></div>
    <x-periode :du="$du" :au="$au" />
    <div class="tableau">
        <table>
            <thead><tr><th>{{ __("N° compte") }}</th><th>{{ __("Compte") }}</th><th class="num">{{ __("Solde initial") }}</th><th class="num">{{ __("Débit") }}</th><th class="num">{{ __("Crédit") }}</th><th class="num">{{ __("Solde débiteur") }}</th><th class="num">{{ __("Solde créditeur") }}</th></tr></thead>
            <tbody>
            @forelse ($lignes as $l)
                <tr>
                    <td>{{ $l->compte->numero_compte }}</td><td>{{ $l->compte->nom }}</td>
                    <td class="num"><x-montant :centimes="$l->initial" /></td>
                    <td class="num"><x-montant :centimes="$l->debit" /></td>
                    <td class="num"><x-montant :centimes="$l->credit" /></td>
                    <td class="num"><x-montant :centimes="max($l->solde, 0)" /></td>
                    <td class="num"><x-montant :centimes="max(-$l->solde, 0)" /></td>
                </tr>
            @empty
                <tr><td colspan="7" class="vide">{{ __("Aucune écriture sur cette période.") }}</td></tr>
            @endforelse
            </tbody>
            <tfoot><tr>
                <td colspan="2">{{ __("Total") }}</td>
                <td class="num"><x-montant :centimes="$lignes->sum('initial')" zero /></td>
                <td class="num"><x-montant :centimes="$lignes->sum('debit')" zero /></td>
                <td class="num"><x-montant :centimes="$lignes->sum('credit')" zero /></td>
                <td class="num"><x-montant :centimes="$lignes->sum(fn ($l) => max($l->solde, 0))" zero /></td>
                <td class="num"><x-montant :centimes="$lignes->sum(fn ($l) => max(-$l->solde, 0))" zero /></td>
            </tr></tfoot>
        </table>
    </div>
@endsection
