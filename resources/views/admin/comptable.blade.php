@extends('layouts.compta')
@section('title', __("Ajouter un comptable"))
@section('content')
    <div class="titre"><h1>{{ __("Ajouter un comptable") }}</h1></div>
    <form class="bloc" method="POST" action="{{ route('company.comptable.store') }}">
        @csrf
        <p>{{ __("Si le comptable est déjà inscrit, son email suffit. Sinon, remplissez aussi son nom et son téléphone : il recevra un lien pour choisir son mot de passe.") }}</p>
        <div class="champs">
            <div><label for="email">{{ __("E-mail du comptable") }}</label><input type="email" id="email" name="email" required value="{{ old('email') }}"></div>
            <div><label for="fullname">{{ __("Nom du comptable") }}</label><input id="fullname" name="fullname" value="{{ old('fullname') }}"></div>
            <div><label for="phone_number">{{ __("Numéro de téléphone") }}</label><input id="phone_number" name="phone_number" value="{{ old('phone_number') }}"></div>
        </div>
        <div class="actions" style="margin-top: 16px">
            <button class="btn">{{ __("Enregistrer") }}</button>
            <a class="btn clair" href="{{ route('admin.dashboard') }}">{{ __("Annuler") }}</a>
        </div>
    </form>
@endsection
