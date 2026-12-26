@extends('layouts.compta')
@section('title', __("Espace fournisseur"))
@section('content')
    <div class="hero">
        <div><h1>{{ __("Espace fournisseur") }}</h1><p>{{ auth()->user()->username }}</p></div>
        <a class="btn" href="{{ route('products.create') }}">{{ __("Ajouter un produit") }}</a>
    </div>
    <div class="cartes">
        <x-indicateur icone="boite" :titre="__('Nombre de produits')" couleur="1"><strong>{{ $nombre }}</strong></x-indicateur>
        <x-indicateur icone="gain" :titre="__('Valeur du stock (MRU)')" couleur="3"><strong><x-montant :centimes="$valeur" zero /></strong></x-indicateur>
        <x-indicateur icone="alerte" :titre="__('Produits en rupture')" couleur="4"><strong @class(['negatif' => $ruptures > 0])>{{ $ruptures }}</strong></x-indicateur>
    </div>
    <div class="graphes">
        <div class="large"><x-cercle :titre="__('Valeur du stock par type')" :parts="$partsTypes" argent legende="MRU" /></div>
        <x-jauge :titre="__('Produits disponibles')" :taux="$disponibles" :detail="($nombre - $ruptures).' / '.$nombre" />
    </div>
    <h2>{{ __("Mes produits") }}</h2>
    <div class="tableau">
        <table>
            <thead><tr><th>{{ __("Nom du produit") }}</th><th>{{ __("Type de produit") }}</th><th class="num">{{ __("Prix (MRU)") }}</th><th class="num">{{ __("Quantité") }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($products as $p)
                <tr>
                    <td>{{ $p->product_name }}</td>
                    <td>{{ $p->product_type ?? '—' }}</td>
                    <td class="num">@if ($p->price === null) — @else <x-montant :centimes="\App\Services\Comptabilite::centimes($p->price)" zero /> @endif</td>
                    <td @class(['num', 'negatif' => ! $p->quantity])>{{ $p->quantity }}</td>
                    <td><div class="actions" style="justify-content: flex-end">
                        <a class="btn clair petit" href="{{ route('products.edit', $p) }}">{{ __("Modifier") }}</a>
                        <form method="POST" action="{{ route('products.destroy', $p) }}" onsubmit="return confirm(@js(__('Supprimer ce produit ?')))">
                            @csrf @method('DELETE')
                            <button class="btn danger petit">{{ __("Supprimer") }}</button>
                        </form>
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="5" class="vide">{{ __("Aucun produit. Ajoutez le premier.") }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $products->links() }}
@endsection
