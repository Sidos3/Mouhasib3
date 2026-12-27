@extends('layouts.compta')
@section('title', __("Vendeurs"))
@section('content')
    <div class="titre"><h1>{{ __("Vendeurs") }}</h1></div>
    <form class="bloc" method="POST" action="{{ route('vendeurs.store') }}">
        @csrf
        <p>{{ __("Un vendeur peut vendre et recevoir les paiements des clients. Il ne voit ni les bénéfices ni la comptabilité, et ne peut rien annuler.") }}</p>
        <div class="champs">
            <div><label for="username">{{ __("Nom d'utilisateur") }}</label><input id="username" name="username" maxlength="255" required autocomplete="off" value="{{ old('username') }}"></div>
            <div><label for="password">{{ __("Mot de passe (8 caractères au moins)") }}</label><input type="password" id="password" name="password" minlength="8" required autocomplete="new-password"></div>
            <div><button class="btn">{{ __("Ajouter un vendeur") }}</button></div>
        </div>
    </form>
    <div class="fiches">
        @forelse ($vendeurs as $v)
            <div class="bloc fiche">
                <div class="fiche-tete"><span class="rond c-1"><x-icone nom="gens" /></span><strong>{{ $v->username }}</strong></div>
                <form class="actions" method="POST" action="{{ route('vendeurs.update', $v->id) }}">@csrf @method('PUT')
                    <input type="password" name="password" minlength="8" required autocomplete="new-password" placeholder="{{ __("Nouveau mot de passe") }}" aria-label="{{ __("Nouveau mot de passe") }}">
                    <button class="btn clair petit">{{ __("Changer") }}</button></form>
                <form method="POST" action="{{ route('vendeurs.destroy', $v->id) }}" onsubmit="return confirm(@js(__('Supprimer l\'accès de ce vendeur ?')))">@csrf @method('DELETE')<button class="btn danger petit">{{ __("Supprimer l'accès") }}</button></form>
            </div>
        @empty
            <p class="bloc vide">{{ __("Aucun vendeur pour le moment.") }}</p>
        @endforelse
    </div>
@endsection
