@extends('layouts.compta')
@section('title', __("Tableau de bord"))
@section('content')
    <div class="titre">
        <h1>{{ $currentCompany->company_name }}</h1>
        <div class="actions">
            <a class="btn" href="{{ route('journals.create') }}">{{ __("Nouvelle écriture") }}</a>
            @if (auth()->user()->role === 'admin')
                <a class="btn clair" href="{{ route('ServiceAdmin') }}">{{ __("Ajouter une entreprise") }}</a>
                @unless (auth()->user()->is_supplier)
                    <form method="POST" action="{{ route('supplier.activate') }}">@csrf<button class="btn clair">{{ __("Devenir fournisseur") }}</button></form>
                @endunless
            @endif
        </div>
    </div>
    <x-periode :du="$du" :au="$au" />
    <div class="cartes">
        <div class="carte"><span>{{ __("Produits") }}</span><strong><x-montant :centimes="$etat->totalProduits" zero /></strong></div>
        <div class="carte"><span>{{ __("Charges") }}</span><strong><x-montant :centimes="$etat->totalCharges" zero /></strong></div>
        <div class="carte"><span>{{ $etat->resultat < 0 ? __('Perte') : __('Bénéfice') }}</span>
            <strong @class(['negatif' => $etat->resultat < 0, 'positif' => $etat->resultat > 0])><x-montant :centimes="abs($etat->resultat)" zero /></strong></div>
        <div class="carte"><span>{{ __("Trésorerie (banque et caisse)") }}</span>
            <strong @class(['negatif' => $etat->tresorerie < 0])><x-montant :centimes="$etat->tresorerie" zero /></strong></div>
    </div>
    <div class="bloc">
        {{ __('Propriétaire') }} : {{ $currentCompany->admin->username }} · {{ __('Comptable') }} : {{ $currentCompany->comptable?->username ?? '—' }} · {{ __('Montants en MRU') }}
    </div>
@endsection
