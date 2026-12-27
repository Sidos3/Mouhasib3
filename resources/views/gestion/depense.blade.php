@extends('layouts.compta')
@section('title', __("Ajouter une dépense"))
@section('content')
    <div class="titre"><h1>{{ __("Ajouter une dépense") }}</h1></div>
    <form class="bloc" method="POST" action="{{ route('depenses.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="champs">
            <div><label for="compte">{{ __("Type de dépense") }}</label><select id="compte" name="compte">@foreach (\App\Services\Gestion::DEPENSES as $n)<option value="{{ $n }}" @selected(old('compte') === $n)>{{ __(\App\Services\Gestion::COMPTES[$n][0]) }}</option>@endforeach</select></div>
            <div><label for="montant">{{ __("Montant (MRU)") }}</label><input type="number" id="montant" name="montant" min="0.01" step="0.01" required autofocus value="{{ old('montant') }}"></div>
            <div><label for="method">{{ __("Paiement") }}</label><select id="method" name="method">@foreach (\App\Models\Operation::MOYENS as $cle => $nom)<option value="{{ $cle }}" @selected(old('method') === $cle)>{{ __($nom) }}</option>@endforeach</select></div>
            <div><label for="date">{{ __("Date") }}</label><input type="date" id="date" name="date" required max="{{ now()->toDateString() }}" value="{{ old('date', now()->toDateString()) }}"></div>
            <div><label for="note">{{ __("Note (facultatif)") }}</label><input id="note" name="note" maxlength="150" value="{{ old('note') }}"></div>
        </div>
        <div class="actions" style="margin-top: 16px"><button class="btn">{{ __("Enregistrer") }}</button><a class="btn clair" href="{{ route('espace') }}">{{ __("Annuler") }}</a></div>
    </form>
@endsection
