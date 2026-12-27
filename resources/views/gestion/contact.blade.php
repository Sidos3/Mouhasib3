@extends('layouts.compta')
@section('title', $contact->name)
@section('content')
    <div class="hero">
        <div><h1>{{ $contact->name }}</h1><p>@if ($contact->phone)<bdi>{{ $contact->phone }}</bdi> · @endif{{ __("Dette") }} : <strong><x-montant :centimes="$dette" zero /></strong></p></div>
        @if ($contact->type === 'client' && $dette > 0 && ($lien = $contact->rappel($dette, $currentCompany->company_name)))<a class="btn" href="{{ $lien }}" target="_blank" rel="noopener noreferrer">{{ __("Rappel par WhatsApp") }}</a>@endif
    </div>
    @if ($dette > 0)
        <form class="bloc filtres" method="POST" action="{{ route('contacts.payer', $contact->id) }}">
            @csrf <input type="hidden" name="token" value="{{ $token }}">
            <div><label for="montant">{{ $contact->type === 'client' ? __("Montant reçu") : __("Montant payé") }}</label><input type="number" id="montant" name="montant" min="0.01" max="{{ $dette / 100 }}" step="0.01" required value="{{ old('montant') }}"></div>
            <div><label for="method">{{ __("Paiement") }}</label><select id="method" name="method">@foreach (\App\Models\Operation::MOYENS as $cle => $nom)<option value="{{ $cle }}">{{ __($nom) }}</option>@endforeach</select></div>
            <button class="btn">{{ __("Enregistrer le paiement") }}</button>
        </form>
    @endif
    @if (auth()->user()->role !== 'vendeur')
        <details class="bloc" @if ($errors->has('ancienne')) open @endif>
            <summary>{{ __("Ajouter une ancienne dette (carnet papier)") }}</summary>
            <form class="filtres" method="POST" action="{{ route('contacts.ancienne', $contact->id) }}">
                @csrf <input type="hidden" name="token" value="{{ $token }}">
                <div><label for="ancienne">{{ __("Montant (MRU)") }}</label><input type="number" id="ancienne" name="ancienne" min="0.01" step="0.01" required value="{{ old('ancienne') }}"></div>
                <div><label for="date">{{ __("Depuis") }}</label><input type="date" id="date" name="date" required max="{{ now()->toDateString() }}" value="{{ old('date') }}"></div>
                <button class="btn clair">{{ __("Enregistrer") }}</button>
            </form>
        </details>
    @endif
    <div class="tableau"><table>
        <thead><tr><th>{{ __("Date") }}</th><th>{{ __("Opération") }}</th><th class="num">{{ __("Total") }}</th><th class="num">{{ __("Payé") }}</th></tr></thead>
        <tbody>
        @forelse ($operations as $o)
            <tr @class(['annulee' => $o->cancelled_at])><td><bdi>{{ $o->date->format('d/m/Y') }}</bdi></td><td>{{ __(\App\Models\Operation::TYPES[$o->type]) }} {{ __("n°") }} {{ $o->number }}@if ($o->cancelled_at) · {{ __("Annulée") }}@endif</td>
                <td class="num"><x-montant :centimes="\App\Services\Comptabilite::centimes($o->total)" zero /></td><td class="num"><x-montant :centimes="\App\Services\Comptabilite::centimes($o->paid)" zero /></td></tr>
        @empty
            <tr><td colspan="4" class="vide">{{ __("Aucune opération.") }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $operations->links() }}
@endsection
