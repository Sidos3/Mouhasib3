@extends('layouts.compta')
@section('title', __("Reçu").' '.$vente->number)
@section('content')
    @php($c = fn ($m) => \App\Services\Comptabilite::centimes($m))
    @if (session('rendu'))<div class="alerte ok no-print rendu">{{ __("À rendre") }} : <strong><x-montant :centimes="session('rendu')" /></strong></div>@endif
    <div class="recu bloc">
        <h1>{{ $currentCompany->company_name }}</h1>
        <p>{{ $currentCompany->company_address }}<br>{{ __("Reçu") }} {{ __("n°") }} {{ $vente->number }} · <bdi>{{ $vente->created_at->format('d/m/Y H:i') }}</bdi><br>{{ __("Vendeur") }} : {{ $vente->user?->username ?? '—' }}@if ($vente->contact)<br>{{ __("Client") }} : {{ $vente->contact->name }}@endif</p>
        @if ($vente->cancelled_at)<p class="negatif"><strong>{{ __("ANNULÉE") }}</strong></p>@endif
        <table>
            @foreach ($vente->lines as $l)
                <tr><td>{{ $l->name }}<br><small><bdi dir="ltr">{{ \App\Models\Article::qte($l->quantity) }} × {{ number_format($l->unit_price, 2, ',', ' ') }}</bdi></small></td><td class="num"><x-montant :centimes="$c($l->total)" zero /></td></tr>
            @endforeach
            <tr class="total"><td>{{ __("Total") }} (MRU)</td><td class="num"><x-montant :centimes="$c($vente->total)" zero /></td></tr>
            <tr><td>{{ __("Payé") }} · {{ __(\App\Models\Operation::MOYENS[$vente->method]) }}</td><td class="num"><x-montant :centimes="$c($vente->paid)" zero /></td></tr>
            @if ($c($vente->paid) < $c($vente->total))<tr><td><b>{{ __("Reste à payer") }}</b></td><td class="num"><b><x-montant :centimes="$c($vente->total) - $c($vente->paid)" /></b></td></tr>@endif
        </table>
        <p>{{ __("Merci de votre visite") }}</p>
    </div>
    <div class="actions" style="justify-content: center">
        <a class="btn" href="{{ route('caisse.index') }}">{{ __("Nouvelle vente") }}</a>
        <button class="btn clair" onclick="window.print()">{{ __("Imprimer / PDF") }}</button>
        @if (! $vente->cancelled_at && auth()->user()->role !== 'vendeur')<x-annuler :operation="$vente" />@endif
    </div>
@endsection
