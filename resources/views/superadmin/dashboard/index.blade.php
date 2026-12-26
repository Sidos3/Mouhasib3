@extends('layouts.compta')
@section('title', __("Utilisateurs"))
@section('content')
    <div class="titre"><h1>{{ __("Utilisateurs") }}</h1></div>
    <div class="cartes">
        <div class="carte"><span>{{ __("Total des utilisateurs") }}</span><strong>{{ $parRole->sum() }}</strong></div>
        <div class="carte"><span>{{ __("Entreprises") }}</span><strong>{{ $entreprises }}</strong></div>
        <div class="carte"><span>{{ __("Administrateurs") }}</span><strong>{{ $parRole['admin'] ?? 0 }}</strong></div>
        <div class="carte"><span>{{ __("Comptables") }}</span><strong>{{ $parRole['comptable'] ?? 0 }}</strong></div>
        <div class="carte"><span>{{ __("Fournisseurs") }}</span><strong>{{ $parRole['fournisseur'] ?? 0 }}</strong></div>
    </div>
    <form class="filtres" method="GET">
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
                    <td>{{ __($roles[$u->role] ?? $u->role) }}</td>
                    <td>
                        @if ($u->role === 'fournisseur')
                            {{ __("Produits") }} : {{ $u->products_count }}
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
