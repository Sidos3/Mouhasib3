@extends('layouts.compta')
@section('title', __("Articles et stock"))
@section('content')
    <div class="titre">
        <h1>{{ __("Articles et stock") }}</h1>
        <div class="actions"><a class="btn" href="{{ route('articles.create') }}">{{ __("Ajouter un article") }}</a><a class="btn clair" href="{{ route('achats.create') }}">{{ __("Nouvel achat") }}</a></div>
    </div>
    <form class="filtres" method="GET">
        <div><label for="q">{{ __("Nom, catégorie ou code-barres") }}</label><input type="search" id="q" name="q" value="{{ $q }}"></div>
        <div><label for="filtre">{{ __("Afficher") }}</label><select id="filtre" name="filtre">
            @foreach (['' => 'Tous', 'bas' => 'Stock à renouveler', 'peremption' => 'Péremption proche'] as $cle => $nom)<option value="{{ $cle }}" @selected($cle === $filtre)>{{ __($nom) }}</option>@endforeach
        </select></div>
        <button class="btn">{{ __("Rechercher") }}</button>
    </form>
    <div class="tableau"><table>
        <thead><tr><th>{{ __("Article") }}</th><th class="num">{{ __("Prix de vente") }}</th><th class="num">{{ __("Prix d'achat") }}</th><th class="num">{{ __("Quantité") }}</th><th>{{ __("Péremption") }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($articles as $a)
            <tr>
                <td>{{ $a->name }}@if ($a->category)<br><small class="aide">{{ $a->category }}</small>@endif</td>
                <td class="num"><x-montant :centimes="\App\Services\Comptabilite::centimes($a->sale_price)" zero /></td>
                <td class="num"><x-montant :centimes="\App\Services\Comptabilite::centimes($a->cost_price)" zero /></td>
                <td @class(['num', 'negatif' => $a->track_stock && $a->quantity <= $a->min_quantity])>@if ($a->track_stock)<bdi>{{ \App\Models\Article::qte($a->quantity) }}</bdi>@else — @endif</td>
                <td @class(['negatif' => $a->expires_at?->isPast()])><bdi>{{ $a->expires_at?->format('d/m/Y') ?? '—' }}</bdi></td>
                <td><div class="actions" style="justify-content: flex-end">
                    <a class="btn clair petit" href="{{ route('articles.edit', $a->id) }}">{{ __("Modifier") }}</a>
                    <form method="POST" action="{{ route('articles.destroy', $a->id) }}" onsubmit="return confirm(@js(__('Supprimer cet article ?')))">@csrf @method('DELETE')<button class="btn danger petit">{{ __("Supprimer") }}</button></form>
                </div></td>
            </tr>
        @empty
            <tr><td colspan="6" class="vide">{{ __("Aucun article trouvé.") }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $articles->links() }}
@endsection
