@extends('layouts.compta')
@section('title', __("Réception de la commande"))
@section('content')
    <div class="titre"><h1>{{ __("Réception de la commande") }} · {{ $commande->fournisseur->username }}</h1></div>
    <form class="bloc" method="POST" action="{{ route('commandes.recevoir', $commande->id) }}">
        @csrf
        <p>{{ __("Reliez chaque produit à votre article. S'il est nouveau, indiquez seulement son prix de vente.") }}</p>
        <div class="tableau"><table>
            <thead><tr><th>{{ __("Produit reçu") }}</th><th class="num">{{ __("Quantité") }}</th><th class="num">{{ __("Prix d'achat") }}</th><th>{{ __("Article dans votre stock") }}</th><th>{{ __("Prix de vente (nouvel article)") }}</th></tr></thead>
            <tbody>
            @foreach ($commande->lines as $l)
                @php($choix = old("lignes.{$l->id}.article_id", old('_token') ? null : $articles->firstWhere('name', $l->name)?->id))
                <tr><td>{{ $l->name }}</td><td class="num">{{ $l->quantity }}</td><td class="num"><x-montant :centimes="\App\Services\Comptabilite::centimes($l->unit_price)" zero /></td>
                    <td><select name="lignes[{{ $l->id }}][article_id]" aria-label="{{ __("Article dans votre stock") }}"><option value="">{{ __("Nouvel article") }}</option>@foreach ($articles as $a)<option value="{{ $a->id }}" @selected($choix == $a->id)>{{ $a->name }}</option>@endforeach</select></td>
                    <td><input type="number" name="lignes[{{ $l->id }}][sale_price]" min="0.01" step="0.01" aria-label="{{ __("Prix de vente") }}" value="{{ old("lignes.{$l->id}.sale_price") }}"></td></tr>
            @endforeach
            </tbody>
        </table></div>
        <div class="champs">
            <div><label>{{ __("Total") }}</label><strong><x-montant :centimes="\App\Services\Comptabilite::centimes($commande->total)" zero /></strong></div>
            <div><label for="recu">{{ __("Montant payé (vide = tout)") }}</label><input type="number" id="recu" name="recu" min="0" step="0.01" value="{{ old('recu') }}"></div>
            <div><label for="method">{{ __("Paiement") }}</label><select id="method" name="method">@foreach (\App\Models\Operation::MOYENS as $cle => $nom)<option value="{{ $cle }}" @selected(old('method') === $cle)>{{ __($nom) }}</option>@endforeach</select></div>
        </div>
        <button class="btn" style="margin-top: 14px">{{ __("Enregistrer la réception") }}</button>
    </form>
@endsection
