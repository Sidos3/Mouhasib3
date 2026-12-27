@extends('layouts.compta')
@section('title', __("Journal"))
@section('content')
    <div class="titre">
        <h1>{{ __("Journal des opérations") }}</h1>
        <div class="actions">
            <a class="btn" href="{{ route('journals.create') }}">{{ __("Nouvelle écriture") }}</a>
            <a class="btn clair" href="{{ route('journals.export', request()->only('code', 'mois')) }}">{{ __("Exporter (Excel)") }}</a>
            <button class="btn clair" onclick="window.print()">{{ __("Imprimer / PDF") }}</button>
        </div>
    </div>
    <form class="filtres" method="GET">
        <div><label for="code">{{ __("Journal") }}</label>
            <select id="code" name="code">
                <option value="">{{ __("Tous") }}</option>
                @foreach (\App\Models\Journal::CODES as $code => $nom)
                    <option value="{{ $code }}" @selected(request('code') === $code)>{{ __($nom) }}</option>
                @endforeach
            </select></div>
        <div><label for="mois">{{ __("Mois") }}</label><input type="month" id="mois" name="mois" value="{{ request('mois') }}"></div>
        <button class="btn">{{ __("Filtrer") }}</button>
    </form>
    <div class="tableau">
        <table>
            <thead><tr><th>{{ __("N° compte") }}</th><th>{{ __("Compte") }}</th><th class="num">{{ __("Débit") }}</th><th class="num">{{ __("Crédit") }}</th></tr></thead>
            <tbody>
            @forelse ($journals as $journal)
                <tr class="groupe">
                    <td colspan="2">{{ $journal->date->format('d/m/Y') }} · {{ __(\App\Models\Journal::CODES[$journal->code_journal]) }} · {{ $journal->libelle }}</td>
                    <td colspan="2">
                        @if ($journal->automatic)
                            <small class="aide">{{ __("Écriture automatique") }}</small>
                        @else
                        <div class="actions" style="justify-content: flex-end">
                            <a class="btn clair petit" href="{{ route('journals.edit', $journal) }}">{{ __("Modifier") }}</a>
                            <form method="POST" action="{{ route('journals.destroy', $journal) }}" onsubmit="return confirm(@js(__('Supprimer cette écriture ?')))">
                                @csrf @method('DELETE')
                                <button class="btn danger petit">{{ __("Supprimer") }}</button>
                            </form>
                        </div>
                        @endif
                    </td>
                </tr>
                @foreach ($journal->entries as $e)
                    <tr>
                        <td>{{ $e->compte->numero_compte }}</td>
                        <td>{{ $e->compte->nom }}</td>
                        <td class="num"><x-montant :centimes="\App\Services\Comptabilite::centimes($e->debit)" /></td>
                        <td class="num"><x-montant :centimes="\App\Services\Comptabilite::centimes($e->credit)" /></td>
                    </tr>
                @endforeach
            @empty
                <tr><td colspan="4" class="vide">{{ __("Aucune écriture.") }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $journals->links() }}
@endsection
