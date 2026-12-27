@extends('layouts.compta')
@section('title', __("Commandes reçues"))
@section('content')
    <div class="titre"><h1>{{ __("Commandes reçues") }}</h1></div>
    <div class="fiches">
        @forelse ($commandes as $c)
            <x-commande :commande="$c" :nom="$c->company->company_name" :telephone="$c->company->admin?->phone_number">
                <small class="aide">{{ $c->company->company_address }}</small>
                @if ($c->status === 'pending')<x-reponse :action="route('supplier.commandes.repondre', $c->id)" />@endif
            </x-commande>
        @empty
            <p class="bloc vide">{{ __("Aucune commande pour le moment.") }}</p>
        @endforelse
    </div>
    {{ $commandes->links() }}
@endsection
