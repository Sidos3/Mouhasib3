@extends('layouts.compta')
@section('title', __("Espace fournisseur"))
@section('content')
    <div class="titre">
        <h1>{{ __("Espace fournisseur") }}</h1>
        <a class="btn" href="{{ route('products.create') }}">{{ __("Ajouter un produit") }}</a>
    </div>
    <div class="cartes">
        <div class="carte"><span>{{ __("Nombre de produits") }}</span><strong>{{ $nombre }}</strong></div>
        <div class="carte"><span>{{ __("Valeur du stock (MRU)") }}</span><strong><x-montant :centimes="$valeur" zero /></strong></div>
        <div class="carte"><span>{{ __("Produits en rupture") }}</span><strong @class(['negatif' => $ruptures > 0])>{{ $ruptures }}</strong></div>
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
