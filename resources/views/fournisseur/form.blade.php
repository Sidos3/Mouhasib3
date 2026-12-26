@extends('layouts.compta')
@section('title', $product->exists ? __("Modifier le produit") : __("Ajouter un produit"))
@section('content')
    <div class="titre"><h1>{{ $product->exists ? __("Modifier le produit") : __("Ajouter un produit") }}</h1></div>
    <form class="bloc" method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}">
        @csrf
        @if ($product->exists) @method('PUT') @endif
        <div class="champs">
            <div><label for="product_name">{{ __("Nom du produit") }}</label><input id="product_name" name="product_name" maxlength="255" required autofocus value="{{ old('product_name', $product->product_name) }}"></div>
            <div><label for="product_type">{{ __("Type de produit") }}</label><input id="product_type" name="product_type" maxlength="100" value="{{ old('product_type', $product->product_type) }}"></div>
            <div><label for="price">{{ __("Prix (MRU)") }}</label><input type="number" id="price" name="price" min="0" step="0.01" required value="{{ old('price', $product->price) }}"></div>
            <div><label for="quantity">{{ __("Quantité") }}</label><input type="number" id="quantity" name="quantity" min="0" step="1" required value="{{ old('quantity', $product->quantity ?? 0) }}"></div>
        </div>
        <div class="actions" style="margin-top: 16px">
            <button class="btn">{{ __("Enregistrer") }}</button>
            <a class="btn clair" href="{{ route('supplier.dashboard') }}">{{ __("Annuler") }}</a>
        </div>
    </form>
@endsection
