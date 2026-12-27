@extends('layouts.compta')
@section('title', __("Achats et dépenses"))
@section('content')
    <div class="titre">
        <h1>{{ __("Opérations") }}</h1>
        <div class="actions"><a class="btn" href="{{ route('achats.create') }}">{{ __("Nouvel achat") }}</a><a class="btn clair" href="{{ route('depenses.create') }}">{{ __("Ajouter une dépense") }}</a></div>
    </div>
    <div class="puces">
        @foreach (['' => 'Tous'] + \App\Models\Operation::TYPES as $cle => $nom)<a @class(['puce', 'actif' => $cle === $type]) href="{{ route('operations.index', $cle ? ['type' => $cle] : []) }}">{{ __($nom) }}</a>@endforeach
    </div>
    <div class="tableau"><table>
        <thead><tr><th>{{ __("N°") }}</th><th>{{ __("Date") }}</th><th>{{ __("Opération") }}</th><th>{{ __("Par") }}</th><th class="num">{{ __("Total") }}</th><th class="num">{{ __("Reste à payer") }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($operations as $o)
            @php($reste = \App\Services\Comptabilite::centimes($o->total) - \App\Services\Comptabilite::centimes($o->paid))
            <tr @class(['annulee' => $o->cancelled_at])>
                <td>{{ $o->number }}</td><td><bdi>{{ $o->date->format('d/m/Y') }}</bdi></td>
                <td>@if ($o->type === 'vente')<a href="{{ route('caisse.recu', $o->id) }}">{{ __("Vente") }}</a>@else{{ __(\App\Models\Operation::TYPES[$o->type]) }}@endif @if ($o->contact)· {{ $o->contact->name }}@endif @if ($o->note)<br><small class="aide">{{ $o->note }}</small>@endif</td>
                <td>{{ $o->user?->username ?? '—' }}</td>
                <td class="num"><x-montant :centimes="\App\Services\Comptabilite::centimes($o->total)" zero /></td>
                <td class="num"><x-montant :centimes="$reste" /></td>
                <td>@if ($o->cancelled_at){{ __("Annulée") }}@else<x-annuler :operation="$o" />@endif</td>
            </tr>
        @empty
            <tr><td colspan="7" class="vide">{{ __("Aucune opération.") }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <p class="aide">{{ __("« Reste à payer » est le montant au moment de l'opération. La dette actuelle est sur la fiche du client ou du fournisseur.") }}</p>
    {{ $operations->links() }}
@endsection
