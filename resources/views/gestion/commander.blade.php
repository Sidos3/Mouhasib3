@extends('layouts.compta')
@section('title', $fournisseur->username)
@section('content')
    <div class="titre"><h1>{{ $fournisseur->username }}</h1><a class="btn clair" href="{{ route('commandes.index') }}">{{ __("Retour") }}</a></div>
    <form method="POST" action="{{ route('commandes.store', $fournisseur->id) }}">
        @csrf <input type="hidden" name="token" value="{{ $token }}">
        <div class="tableau"><table>
            <thead><tr><th>{{ __("Article") }}</th><th class="num">{{ __("Prix (MRU)") }}</th><th class="num">{{ __("Disponible") }}</th><th>{{ __("Quantité voulue") }}</th></tr></thead>
            <tbody>
            @forelse ($produits as $p)
                <tr><td>{{ $p->product_name }}@if ($p->product_type)<br><small class="aide">{{ $p->product_type }}</small>@endif</td><td class="num"><x-montant :centimes="\App\Services\Comptabilite::centimes($p->price)" zero /></td><td class="num">{{ $p->quantity }}</td>
                    <td><input type="number" name="quantites[{{ $p->id }}]" min="0" max="{{ $p->quantity }}" step="1" value="{{ old('quantites.'.$p->id) }}" aria-label="{{ __("Quantité voulue") }} {{ $p->product_name }}"></td></tr>
            @empty
                <tr><td colspan="4" class="vide">{{ __("Aucun article trouvé.") }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="bloc"><label for="message">{{ __("Votre message (facultatif)") }}</label><input id="message" name="message" maxlength="500" value="{{ old('message') }}">
            <p class="aide">{{ __("Le fournisseur accepte ou refuse. S'il accepte, vous voyez chacun le téléphone de l'autre pour organiser la livraison.") }}</p>
            <button class="btn">{{ __("Envoyer la commande") }}</button></div>
    </form>
@endsection
