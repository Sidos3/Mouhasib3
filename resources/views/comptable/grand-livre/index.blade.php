@extends('layouts.compta')
@section('title', __("Grand livre"))
@section('content')
    <div class="titre"><h1>{{ __("Grand livre") }}</h1></div>
    <x-periode :du="$du" :au="$au" />
    <div class="tableau">
        <table>
            <thead><tr><th>{{ __("Date") }}</th><th>{{ __("Journal") }}</th><th>{{ __("Libellé") }}</th><th class="num">{{ __("Débit") }}</th><th class="num">{{ __("Crédit") }}</th><th class="num">{{ __("Solde") }}</th></tr></thead>
            <tbody>
            @forelse ($lignes as $l)
                <tr class="groupe"><td colspan="5">{{ $l->compte->numero_compte }} – {{ $l->compte->nom }}</td>
                    <td class="num">{{ __('Initial :') }} <x-montant :centimes="$l->initial" zero /></td></tr>
                @foreach ($l->details as $d)
                    <tr>
                        <td>{{ \Illuminate\Support\Carbon::parse($d->date)->format('d/m/Y') }}</td>
                        <td>{{ __(\App\Models\Journal::CODES[$d->code_journal]) }}</td>
                        <td>{{ $d->libelle }}</td>
                        <td class="num"><x-montant :centimes="$d->debit" /></td>
                        <td class="num"><x-montant :centimes="$d->credit" /></td>
                        <td class="num"><x-montant :centimes="$d->solde" zero /></td>
                    </tr>
                @endforeach
                <tr class="total"><td colspan="3">{{ __("Total du compte") }}</td>
                    <td class="num"><x-montant :centimes="$l->debit" zero /></td>
                    <td class="num"><x-montant :centimes="$l->credit" zero /></td>
                    <td class="num"><x-montant :centimes="$l->solde" zero /></td></tr>
            @empty
                <tr><td colspan="6" class="vide">{{ __("Aucune écriture sur cette période.") }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <p class="no-print">{{ __("Un solde négatif est un solde créditeur.") }}</p>
@endsection
