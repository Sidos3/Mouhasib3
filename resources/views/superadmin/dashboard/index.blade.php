@extends('layouts.compta')
@section('title', __("Utilisateurs"))
@section('content')
    <div class="hero">
        <div><h1>{{ __("Tableau de bord") }}</h1><p>{{ __("Vue d'ensemble de tous les comptes de l'application") }}</p></div>
        <a class="btn" href="#liste">{{ __("Voir tous les utilisateurs") }}</a>
    </div>
    <div class="cartes">
        <x-indicateur icone="gens" :titre="__('Total des utilisateurs')" couleur="1"><strong>{{ $total }}</strong></x-indicateur>
        <x-indicateur icone="entreprise" :titre="__('Entreprises')" couleur="3"><strong>{{ $entreprises }}</strong></x-indicateur>
        <x-indicateur icone="nouveau" :titre="__('Nouveaux (30 jours)')" couleur="5"><strong>{{ $nouveaux }}</strong></x-indicateur>
        <x-indicateur icone="attente" :titre="__('Comptes non confirmés')" couleur="2"><strong>{{ $total - $confirmes }}</strong></x-indicateur>
    </div>
    <div class="graphes">
        <x-colonnes :titre="__('Inscriptions par mois')" :mois="$mois" :series="[['label' => __('Inscriptions'), 'couleur' => 1, 'valeurs' => $inscriptions]]" />
        <x-jauge :titre="__('Comptes confirmés')" :taux="$tauxConfirmes" :detail="$confirmes.' / '.$total" />
        <div class="plein"><x-cercle :titre="__('Utilisateurs par rôle')" :parts="$partsRoles" :legende="__('Utilisateurs')" /></div>
    </div>
    <h2 id="liste">{{ __("Utilisateurs") }}</h2>
    <form class="filtres" method="GET" action="#liste">
        <div><label for="q">{{ __("Nom, e-mail ou téléphone") }}</label><input type="search" id="q" name="q" value="{{ $q }}"></div>
        <div>
            <label for="role">{{ __("Rôle") }}</label>
            <select id="role" name="role">
                <option value="">{{ __("Tous") }}</option>
                @foreach ($roles as $cle => $libelle)
                    <option value="{{ $cle }}" @selected($cle === $role)>{{ __($libelle) }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn">{{ __("Rechercher") }}</button>
    </form>
    <div class="tableau">
        <table>
            <thead><tr><th>{{ __("Nom d'utilisateur") }}</th><th>{{ __("Contact") }}</th><th>{{ __("Rôle") }}</th><th>{{ __("Activité") }}</th><th>{{ __("État") }}</th><th>{{ __("Inscrit le") }}</th></tr></thead>
            <tbody>
            @forelse ($users as $u)
                <tr>
                    <td>{{ $u->username }}</td>
                    <td><bdi>{{ $u->email }}</bdi>@if ($u->phone_number)<br><bdi>{{ $u->phone_number }}</bdi>@endif</td>
                    <td><span class="pastille c-{{ array_search($u->role, array_keys($roles)) + 1 }}">{{ __($roles[$u->role] ?? $u->role) }}</span></td>
                    <td>
                        @if ($u->role === 'fournisseur')
                            {{ __("Nombre de produits") }} : {{ $u->products_count }}
                        @else
                            {{ $u->ownedCompanies->concat($u->managedCompanies)->pluck('company_name')->join(' · ') ?: '—' }}
                        @endif
                    </td>
                    <td>{{ $u->is_confirmed ? __("Confirmé") : __("Non confirmé") }}</td>
                    <td><bdi>{{ $u->created_at?->format('d/m/Y') ?? '—' }}</bdi></td>
                </tr>
            @empty
                <tr><td colspan="6" class="vide">{{ __("Aucun utilisateur trouvé.") }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
@endsection
