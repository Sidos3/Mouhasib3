@extends('layouts.compta')
@section('title', __("Tableau de bord"))
@section('content')
    <div class="hero">
        <div>
            <h1>{{ $currentCompany->company_name }}</h1>
            <p>{{ __('Propriétaire') }} : {{ $currentCompany->admin->username }} · {{ __('Comptable') }} : {{ $currentCompany->comptable?->username ?? '—' }}</p>
        </div>
        <div class="actions">
            <a class="btn" href="{{ route('journals.create') }}">{{ __("Nouvelle écriture") }}</a>
            @if (auth()->user()->role === 'admin')
                @unless ($currentCompany->comptable_user_id)
                    <a class="btn clair" href="{{ route('company.comptable.create') }}">{{ __("Ajouter un comptable") }}</a>
                @endunless
                <a class="btn clair" href="{{ route('ServiceAdmin') }}">{{ __("Ajouter une entreprise") }}</a>
            @endif
        </div>
    </div>
    <x-periode :du="$du" :au="$au" />
    <div class="cartes">
        <x-indicateur icone="hausse" :titre="__('Produits')" couleur="1"><strong><x-montant :centimes="$etat->totalProduits" zero /></strong></x-indicateur>
        <x-indicateur icone="baisse" :titre="__('Charges')" couleur="2"><strong><x-montant :centimes="$etat->totalCharges" zero /></strong></x-indicateur>
        <x-indicateur icone="gain" :titre="$etat->resultat < 0 ? __('Perte') : __('Bénéfice')" couleur="3">
            <strong @class(['negatif' => $etat->resultat < 0, 'positif' => $etat->resultat > 0])><x-montant :centimes="abs($etat->resultat)" zero /></strong>
        </x-indicateur>
        <x-indicateur icone="banque" :titre="__('Trésorerie (banque et caisse)')" couleur="5">
            <strong @class(['negatif' => $etat->tresorerie < 0])><x-montant :centimes="$etat->tresorerie" zero /></strong>
        </x-indicateur>
    </div>
    <div class="graphes">
        <x-colonnes :titre="__('Produits et charges par mois')" :mois="$mois" argent :series="[
            ['label' => __('Produits'), 'couleur' => 1, 'valeurs' => $parMois['produits']],
            ['label' => __('Charges'), 'couleur' => 2, 'valeurs' => $parMois['charges']],
        ]" />
        <x-jauge :titre="__('Marge')" :taux="$marge" :detail="__('Part des produits qui reste en bénéfice')" />
        <x-cercle :titre="__('Répartition des charges')" :parts="$partsCharges" argent legende="MRU" />
        <x-cercle :titre="__('Répartition des produits')" :parts="$partsProduits" argent legende="MRU" />
        <section class="bloc plein">
            <div class="graphe-tete"><h2>{{ __("Dernières écritures") }}</h2><a href="{{ route('journals.index') }}">{{ __("Voir le journal") }}</a></div>
            <ul class="dernieres">
                @forelse ($dernieres as $j)
                    <li><div>{{ $j->libelle }}<small><bdi>{{ \Illuminate\Support\Carbon::parse($j->date)->format('d/m/Y') }}</bdi></small></div><b><x-montant :centimes="\App\Services\Comptabilite::centimes($j->entries_sum_debit)" zero /></b></li>
                @empty
                    <li class="vide">{{ __("Pas encore de données.") }}</li>
                @endforelse
            </ul>
        </section>
    </div>
    <p>{{ __('Montants en MRU') }}</p>
@endsection
