@extends('layouts.compta')
@section('title', $currentCompany->company_name)
@section('content')
    <link rel="stylesheet" href="{{ asset('css/accueil.css') }}">
    <div class="hero">
        <div><h1>{{ $currentCompany->company_name }}</h1><p>{{ __("Que voulez-vous faire maintenant ?") }}</p></div>
        <div class="actions">
            <a class="btn" href="{{ route('caisse.index') }}">{{ __("Nouvelle vente") }}</a>
            <a class="btn clair" href="{{ route('depenses.create') }}">{{ __("Ajouter une dépense") }}</a>
        </div>
    </div>
    @if ($candidatures && auth()->user()->role === 'admin')<a class="alerte attente" href="{{ route('company.comptable') }}">{{ __("Un comptable veut travailler avec vous. Voir sa demande.") }}</a>@endif
    @if ($acceptees)<a class="alerte attente" href="{{ route('commandes.index') }}">{{ __("Une commande est acceptée par le fournisseur. La voir.") }}</a>@endif
    <h2>{{ __("Aujourd'hui") }}</h2>
    <div class="cartes">
        <x-indicateur icone="hausse" :titre="__('Ventes du jour').' ('.$nombre.')'" couleur="1"><strong><x-montant :centimes="$total" zero /></strong></x-indicateur>
        <x-indicateur icone="gain" :titre="__('Marge du jour')" couleur="3"><strong @class(['negatif' => $marge < 0])><x-montant :centimes="$marge" zero /></strong></x-indicateur>
        <x-indicateur icone="gens" :titre="__('Dettes des clients')" couleur="2"><strong><x-montant :centimes="$dettes" zero /></strong></x-indicateur>
    </div>
    @if ($nbBas || $nbPerimes || $vendeurs->count() > 1)
        <div class="fiches">
            @if ($nbBas)
                <section class="bloc">
                    <div class="graphe-tete"><h2>{{ __("Stock à renouveler") }} <span class="compteur">{{ $nbBas }}</span></h2><a href="{{ route('articles.index', ['filtre' => 'bas']) }}">{{ __("Voir tout") }}</a></div>
                    <ul class="dernieres">@foreach ($bas as $a)<li><span>{{ $a->name }}</span><b class="negatif"><bdi>{{ \App\Models\Article::qte($a->quantity) }}</bdi></b></li>@endforeach</ul>
                </section>
            @endif
            @if ($nbPerimes)
                <section class="bloc">
                    <div class="graphe-tete"><h2>{{ __("Péremption proche") }} <span class="compteur">{{ $nbPerimes }}</span></h2><a href="{{ route('articles.index', ['filtre' => 'peremption']) }}">{{ __("Voir tout") }}</a></div>
                    <ul class="dernieres">@foreach ($perimes as $a)<li><span>{{ $a->name }}</span><b @class(['negatif' => $a->expires_at->isPast()])><bdi>{{ $a->expires_at->format('d/m/Y') }}</bdi></b></li>@endforeach</ul>
                </section>
            @endif
            @if ($vendeurs->count() > 1)
                <section class="bloc">
                    <h2>{{ __("Ventes par vendeur") }}</h2>
                    <ul class="dernieres">@foreach ($vendeurs as $v)<li><span>{{ $v['nom'] }}</span><b><x-montant :centimes="$v['total']" zero /></b></li>@endforeach</ul>
                </section>
            @endif
        </div>
    @endif
    <h2>{{ __("Vos programmes") }}</h2>
    <div class="tuiles programmes">
        @foreach (array_filter([
            ['caisse.index', 'caisse', 1, 'Point de vente', 'Vendre et imprimer un reçu'],
            ['articles.index', 'boite', 3, 'Articles et stock', 'Prix, quantités et péremption'],
            ['operations.index', 'camion', 2, 'Achats et dépenses', 'Tout ce qui entre et sort'],
            ['commandes.index', 'panier', 1, 'Commander', 'Acheter aux fournisseurs inscrits'],
            ['contacts.index', 'gens', 5, 'Clients et dettes', 'Qui vous doit, et combien'],
            ['cloture.index', 'croix', 4, 'Clôture de caisse', "Comparer l'argent compté et attendu"],
            auth()->user()->role === 'admin' ? ['vendeurs.index', 'plus', 1, 'Vendeurs', 'Un compte pour chaque vendeur'] : null,
            [auth()->user()->role === 'admin' ? 'admin.dashboard' : 'comptable.dashboard', 'calcul', 3, 'Comptabilité', 'Écritures créées automatiquement'],
            auth()->user()->role === 'admin' ? ['company.comptable', 'livre', 5, 'Mon comptable', 'Inviter ou chercher un comptable'] : null,
        ]) as [$route, $icone, $couleur, $nom, $texte])
            <a class="tuile" href="{{ route($route) }}">
                <span class="rond c-{{ $couleur }}"><x-icone :nom="$icone" /></span>
                <strong>{{ __($nom) }}</strong><small>{{ __($texte) }}</small>
            </a>
        @endforeach
    </div>
@endsection
