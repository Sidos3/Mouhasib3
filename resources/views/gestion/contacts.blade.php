@extends('layouts.compta')
@php($client = $type === 'client')
@section('title', $client ? __("Clients et dettes") : __("Fournisseurs"))
@section('content')
    <div class="titre"><h1>{{ $client ? __("Clients et dettes") : __("Fournisseurs") }}</h1></div>
    @if (auth()->user()->role !== 'vendeur')
        <div class="puces"><a @class(['puce', 'actif' => $client]) href="{{ route('contacts.index') }}">{{ __("Clients") }}</a><a @class(['puce', 'actif' => ! $client]) href="{{ route('contacts.index', ['type' => 'fournisseur']) }}">{{ __("Fournisseurs") }}</a></div>
    @endif
    <div class="cartes"><x-indicateur icone="gens" :titre="$client ? __('Vos clients vous doivent') : __('Vous devez à vos fournisseurs')" :couleur="$client ? 1 : 4"><strong><x-montant :centimes="$contacts->sum('dette')" zero /></strong></x-indicateur></div>
    <form class="bloc filtres" method="POST" action="{{ route('contacts.store') }}">
        @csrf <input type="hidden" name="type" value="{{ $type }}">
        <div><label for="name">{{ __("Nom") }}</label><input id="name" name="name" maxlength="255" required value="{{ old('name') }}"></div>
        <div><label for="phone">{{ __("Téléphone") }}</label><input id="phone" name="phone" maxlength="20" inputmode="tel" value="{{ old('phone') }}"></div>
        <button class="btn">{{ $client ? __("Ajouter un client") : __("Ajouter un fournisseur") }}</button>
    </form>
    <div class="tableau"><table>
        <thead><tr><th>{{ __("Nom") }}</th><th>{{ __("Téléphone") }}</th><th class="num">{{ __("Dette") }}</th><th>{{ __("Depuis") }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($contacts as $c)
            <tr>
                <td><a href="{{ route('contacts.show', $c->id) }}">{{ $c->name }}</a></td><td><bdi>{{ $c->phone ?? '—' }}</bdi></td>
                <td @class(['num', 'negatif' => $c->dette > 0])><x-montant :centimes="$c->dette" zero /></td>
                <td><bdi>{{ $c->depuis?->format('d/m/Y') ?? '—' }}</bdi></td>
                <td><div class="actions" style="justify-content: flex-end">
                    @if ($client && $c->dette > 0 && ($lien = $c->rappel($c->dette, $currentCompany->company_name)))<a class="btn clair petit" href="{{ $lien }}" target="_blank" rel="noopener noreferrer">{{ __("Rappel par WhatsApp") }}</a>@endif
                    @if ($c->dette > 0)<a class="btn petit" href="{{ route('contacts.show', $c->id) }}">{{ __("Paiement") }}</a>@endif
                </div></td>
            </tr>
        @empty
            <tr><td colspan="5" class="vide">{{ __("Aucun contact pour le moment.") }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
@endsection
