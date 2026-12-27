@extends('layouts.compta')
@section('title', __("Comptable de l'entreprise"))
@section('content')
    <div class="hero">
        <div>
            <h1>{{ __("Comptable de l'entreprise") }}</h1>
            <p>{{ $company->comptable ? $company->comptable->username : __("Choisissez un comptable disponible, ou invitez le vôtre.") }}</p>
        </div>
        @unless ($company->comptable)
            <form method="POST" action="{{ route('company.comptable.recherche') }}">
                @csrf @method('PUT')
                <button @class(['btn', 'clair' => $company->seeks_accountant]) name="seeks_accountant" value="{{ $company->seeks_accountant ? 0 : 1 }}">
                    {{ $company->seeks_accountant ? __("Retirer mon annonce") : __("Publier : je cherche un comptable") }}
                </button>
            </form>
        @endunless
    </div>

    @if ($company->comptable)
        <div class="bloc fiche">
            <x-fiche-comptable :comptable="$company->comptable" />
            <p><bdi>{{ $company->comptable->email }}</bdi>@if ($company->comptable->phone_number) · <bdi>{{ $company->comptable->phone_number }}</bdi>@endif</p>
            <form method="POST" action="{{ route('company.comptable.noter') }}">
                @csrf @method('PUT')
                <div class="champs">
                    <div><label for="stars">{{ __("Votre note") }}</label><select id="stars" name="stars">@foreach ([5 => 'Excellent', 4 => 'Très bien', 3 => 'Bien', 2 => 'Moyen', 1 => 'Mauvais'] as $n => $t)<option value="{{ $n }}" @selected(old('stars', $avis?->stars) == $n)>{{ $n }} · {{ __($t) }}</option>@endforeach</select></div>
                    <div><label for="comment">{{ __("Votre avis (facultatif)") }}</label><input id="comment" name="comment" maxlength="500" value="{{ old('comment', $avis?->comment) }}"></div>
                </div>
                <p class="aide">{{ __("Les autres entreprises voient la note moyenne. Le comptable voit aussi votre avis et le nom de votre entreprise.") }}</p>
                <button class="btn">{{ $avis ? __("Modifier mon avis") : __("Donner mon avis") }}</button>
            </form>
            <form method="POST" action="{{ route('company.comptable.retirer') }}" onsubmit="return confirm(@js(__('Ce comptable ne pourra plus voir les comptes de cette entreprise. Continuer ?')))">
                @csrf @method('DELETE')
                <button class="btn danger">{{ __("Mettre fin à la collaboration") }}</button>
            </form>
        </div>
    @else
        @if ($candidatures->isNotEmpty())
            <h2>{{ __("Candidatures reçues") }}</h2>
            <div class="fiches">
                @foreach ($candidatures as $d)
                    <div class="bloc fiche">
                        <x-fiche-comptable :comptable="$d->comptable" />
                        @if ($d->message)<p class="mot">« {{ $d->message }} »</p>@endif
                        <x-reponse :action="route('company.comptable.repondre', $d->id)" />
                    </div>
                @endforeach
            </div>
            <p class="aide">{{ __("En acceptant, vous donnez à ce comptable l'accès aux comptes de cette entreprise.") }}</p>
        @endif

        <h2>{{ __("Comptables disponibles") }}</h2>
        <form class="filtres" method="GET">
            <div><label for="ville">{{ __("Ville") }}</label><input type="search" id="ville" name="ville" value="{{ $ville }}"></div>
            <button class="btn">{{ __("Rechercher") }}</button>
        </form>
        <div class="fiches">
            @forelse ($comptables as $c)
                <form class="bloc fiche" method="POST" action="{{ route('company.comptable.proposer', $c->id) }}">
                    @csrf
                    <x-fiche-comptable :comptable="$c" />
                    <small class="aide">{{ __("Entreprises suivies") }} : {{ $c->managed_companies_count }}</small>
                    <input name="message" maxlength="500" placeholder="{{ __("Votre message (facultatif)") }}" aria-label="{{ __("Votre message (facultatif)") }}">
                    <button class="btn">{{ __("Envoyer une offre") }}</button>
                </form>
            @empty
                <p class="bloc vide">{{ __("Aucun comptable disponible pour le moment. Publiez votre annonce pour recevoir des candidatures.") }}</p>
            @endforelse
        </div>
        {{ $comptables->links() }}

        @if ($offres->isNotEmpty())
            <h2>{{ __("Offres envoyées") }}</h2>
            <ul class="bloc dernieres">
                @foreach ($offres as $d)
                    <li><span>{{ $d->comptable->username }}</span><b>{{ $d->status === 'pending' ? __("En attente") : __("Refusée") }}</b></li>
                @endforeach
            </ul>
        @endif

        <details class="bloc" @if ($errors->hasAny(['email', 'fullname', 'phone_number'])) open @endif>
            <summary>{{ __("J'ai déjà un comptable : l'inviter par e-mail") }}</summary>
            <form method="POST" action="{{ route('company.comptable.store') }}">
                @csrf
                <p>{{ __("Si le comptable est déjà inscrit, son email suffit. Sinon, remplissez aussi son nom et son téléphone : il recevra un lien pour choisir son mot de passe.") }}</p>
                <div class="champs">
                    <div><label for="email">{{ __("E-mail du comptable") }}</label><input type="email" id="email" name="email" required value="{{ old('email') }}"></div>
                    <div><label for="fullname">{{ __("Nom du comptable") }}</label><input id="fullname" name="fullname" value="{{ old('fullname') }}"></div>
                    <div><label for="phone_number">{{ __("Numéro de téléphone") }}</label><input id="phone_number" name="phone_number" value="{{ old('phone_number') }}"></div>
                </div>
                <button class="btn" style="margin-top: 14px">{{ __("Enregistrer") }}</button>
            </form>
        </details>
    @endif
@endsection
