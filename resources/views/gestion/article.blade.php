@extends('layouts.compta')
@section('title', $article->exists ? __("Modifier l'article") : __("Ajouter un article"))
@section('content')
    @php($n = fn ($champ) => $article->$champ === null ? '' : (float) $article->$champ)
    <div class="titre"><h1>{{ $article->exists ? __("Modifier l'article") : __("Ajouter un article") }}</h1></div>
    <form class="bloc" method="POST" action="{{ $article->exists ? route('articles.update', $article->id) : route('articles.store') }}">
        @csrf
        @if ($article->exists) @method('PUT') <input type="hidden" name="quantite_affichee" value="{{ $n('quantity') }}"> @endif
        <div class="champs">
            <div><label for="name">{{ __("Nom de l'article") }}</label><input id="name" name="name" maxlength="255" required autofocus value="{{ old('name', $article->name) }}"></div>
            <div><label for="category">{{ __("Catégorie") }}</label><input id="category" name="category" maxlength="100" value="{{ old('category', $article->category) }}"></div>
            <div><label for="barcode">{{ __("Code-barres (facultatif)") }}</label><input id="barcode" name="barcode" maxlength="50" value="{{ old('barcode', $article->barcode) }}" onkeydown="if (event.key === 'Enter') event.preventDefault()"></div>
            <div><label for="sale_price">{{ __("Prix de vente") }}</label><input type="number" id="sale_price" name="sale_price" min="0.01" step="0.01" required value="{{ old('sale_price', $n('sale_price')) }}"></div>
            <div><label for="cost_price">{{ __("Prix d'achat") }}</label><input type="number" id="cost_price" name="cost_price" min="0" step="0.01" value="{{ old('cost_price', $n('cost_price')) }}"></div>
            <div><label for="quantity">{{ __("Quantité en stock") }}</label><input type="number" id="quantity" name="quantity" min="0" step="0.001" value="{{ old('quantity', $n('quantity')) }}"></div>
            <div><label for="min_quantity">{{ __("M'alerter à partir de") }}</label><input type="number" id="min_quantity" name="min_quantity" min="0" step="0.001" value="{{ old('min_quantity', $n('min_quantity')) }}"></div>
            <div><label for="expires_at">{{ __("Date de péremption (facultatif)") }}</label><input type="date" id="expires_at" name="expires_at" value="{{ old('expires_at', $article->expires_at?->format('Y-m-d')) }}"></div>
        </div>
        <label class="coche" style="margin-top: 14px"><input type="checkbox" name="track_stock" value="1" @checked(old('_token') ? old('track_stock') : $article->track_stock)> {{ __("Suivre le stock (décochez pour un plat ou un service)") }}</label>
        <div class="actions"><button class="btn">{{ __("Enregistrer") }}</button><a class="btn clair" href="{{ route('articles.index') }}">{{ __("Annuler") }}</a></div>
    </form>
@endsection
