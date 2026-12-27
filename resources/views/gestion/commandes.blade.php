@extends('layouts.compta')
@section('title', __("Commander"))
@section('content')
    <div class="titre"><h1>{{ __("Commander à un fournisseur") }}</h1></div>
    <form class="filtres" method="GET">
        <div><label for="q">{{ __("Quel produit cherchez-vous ?") }}</label><input type="search" id="q" name="q" value="{{ $q }}"></div>
        <button class="btn">{{ __("Rechercher") }}</button>
    </form>
    @if ($manquants->isNotEmpty())
        <div class="puces"><span class="aide">{{ __("Stock à renouveler") }} :</span>@foreach ($manquants as $m)<a @class(['puce', 'actif' => $m === $q]) href="{{ route('commandes.index', ['q' => $m]) }}">{{ $m }}</a>@endforeach</div>
    @endif
    <div class="fiches">
        @forelse ($fournisseurs as $f)
            <div class="bloc fiche">
                <div class="fiche-tete"><span class="rond c-2"><x-icone nom="camion" /></span><div><strong>{{ $f->username }}</strong><small>{{ __("Nombre de produits") }} : {{ $f->products_count }}</small></div></div>
                <a class="btn" href="{{ route('commandes.create', $f->id) }}">{{ __("Voir les produits") }}</a>
            </div>
        @empty
            <p class="bloc vide">{{ __("Aucun fournisseur inscrit ne propose ce produit pour le moment.") }}</p>
        @endforelse
    </div>
    <h2>{{ __("Mes commandes") }}</h2>
    <div class="fiches">
        @forelse ($commandes as $c)
            <x-commande :commande="$c" :nom="$c->fournisseur->username" :telephone="$c->fournisseur->phone_number">
                @if ($c->status === 'pending')
                    <form method="POST" action="{{ route('commandes.annuler', $c->id) }}" onsubmit="return confirm(@js(__('Annuler cette commande ?')))">@csrf<button class="btn danger petit">{{ __("Annuler la commande") }}</button></form>
                @elseif ($c->status === 'accepted')
                    <a class="btn" href="{{ route('commandes.reception', $c->id) }}">{{ __("J'ai reçu la marchandise") }}</a>
                @endif
            </x-commande>
        @empty
            <p class="bloc vide">{{ __("Aucune commande pour le moment.") }}</p>
        @endforelse
    </div>
    {{ $commandes->links() }}
@endsection
