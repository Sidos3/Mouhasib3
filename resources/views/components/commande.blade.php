@props(['commande', 'nom', 'telephone' => null])
<div class="bloc fiche">
    <div class="graphe-tete"><strong>{{ $nom }}</strong><span @class(['etat', $commande->status])>{{ __(\App\Models\Commande::ETATS[$commande->status]) }}</span></div>
    <small class="aide">{{ __("n°") }} {{ $commande->id }} · <bdi>{{ $commande->created_at->format('d/m/Y') }}</bdi>@if ($telephone && in_array($commande->status, ['accepted', 'received'])) · <bdi>{{ $telephone }}</bdi>@endif</small>
    <ul class="dernieres">@foreach ($commande->lines as $l)<li><span>{{ $l->name }} <bdi>× {{ $l->quantity }}</bdi></span><b><x-montant :centimes="\App\Services\Comptabilite::centimes($l->unit_price) * $l->quantity" zero /></b></li>@endforeach
        <li><strong>{{ __("Total") }}</strong><b><x-montant :centimes="\App\Services\Comptabilite::centimes($commande->total)" zero /></b></li></ul>
    @if ($commande->message)<p class="mot">{{ $commande->message }}</p>@endif
    {{ $slot }}
</div>
