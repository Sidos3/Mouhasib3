@extends('layouts.compta')
@section('title', __("Trouver du travail"))
@section('content')
    <div class="hero">
        <div>
            <h1>{{ __("Trouver du travail") }}</h1>
            <p>{{ $moi->is_available ? __("Votre profil est visible par les entreprises.") : __("Votre profil est caché. Complétez-le pour recevoir des offres.") }}</p>
        </div>
    </div>

    @if ($offres->isNotEmpty())
        <h2>{{ __("Offres reçues") }}</h2>
        <div class="fiches">
            @foreach ($offres as $d)
                <div class="bloc fiche">
                    <x-fiche-entreprise :company="$d->company" />
                    @if ($d->message)<p class="mot">{{ $d->message }}</p>@endif
                    <x-reponse :action="route('travail.repondre', $d->id)" />
                </div>
            @endforeach
        </div>
    @endif

    <form class="bloc" method="POST" action="{{ route('travail.profil') }}">
        @csrf @method('PUT')
        <h2>{{ __("Mon profil") }}</h2>
        <label class="coche"><input type="checkbox" name="is_available" value="1" @checked(old('is_available', $moi->is_available))> {{ __("Je cherche du travail : montrer mon profil aux entreprises") }}</label>
        <div class="champs">
            <div><label for="city">{{ __("Ville") }}</label><input id="city" name="city" maxlength="100" value="{{ old('city', $moi->city) }}"></div>
            <div><label for="experience">{{ __("Années d'expérience") }}</label><input type="number" id="experience" name="experience" min="0" max="60" value="{{ old('experience', $moi->experience) }}"></div>
        </div>
        <label for="bio" style="margin-top: 12px">{{ __("Présentez-vous en quelques mots") }}</label>
        <textarea id="bio" name="bio" rows="3" maxlength="500">{{ old('bio', $moi->bio) }}</textarea>
        <p class="aide">{{ __("Votre e-mail et votre téléphone ne sont montrés qu'à l'entreprise avec qui vous travaillez.") }}</p>
        <button class="btn">{{ __("Enregistrer") }}</button>
    </form>

    <div class="bloc">
        <h2>{{ __("Amenez vos clients") }}</h2>
        <p>{{ __("Envoyez ce lien à vos clients. Quand l'un d'eux crée son entreprise, votre demande lui arrive aussitôt et il vous donne l'accès.") }}</p>
        <div class="invitation">
            <input readonly value="{{ $lien }}" aria-label="{{ __("Votre lien") }}" onfocus="this.select()">
            <a class="btn" target="_blank" rel="noopener noreferrer" href="https://wa.me/?text={{ rawurlencode(__("Gérez votre commerce avec Mouhasib, je suis votre comptable :").' '.$lien) }}">{{ __("Envoyer par WhatsApp") }}</a>
        </div>
        <p class="aide">{{ __("Personnes inscrites avec votre lien") }} : <strong>{{ $filleuls }}</strong></p>
    </div>
    @if ($moi->avis->isNotEmpty())
        <h2>{{ __("Avis sur votre travail") }} <span class="etoiles"><bdi>★ {{ number_format($moi->avis->avg('stars'), 1, ',', '') }} / 5</bdi></span></h2>
        <ul class="bloc dernieres">@foreach ($moi->avis as $a)<li><span>{{ $a->company->company_name }}@if ($a->comment) · {{ $a->comment }}@endif</span><b><bdi>{{ $a->stars }} / 5</bdi></b></li>@endforeach</ul>
    @endif

    <h2>{{ __("Entreprises qui cherchent un comptable") }}</h2>
    <div class="fiches">
        @forelse ($entreprises as $c)
            <form class="bloc fiche" method="POST" action="{{ route('travail.postuler', $c->id) }}">
                @csrf
                <x-fiche-entreprise :company="$c" />
                <input name="message" maxlength="500" placeholder="{{ __("Votre message (facultatif)") }}" aria-label="{{ __("Votre message (facultatif)") }}">
                <button class="btn">{{ __("Postuler") }}</button>
            </form>
        @empty
            <p class="bloc vide">{{ __("Aucune entreprise ne cherche de comptable pour le moment.") }}</p>
        @endforelse
    </div>
    {{ $entreprises->links() }}

    @if ($candidatures->isNotEmpty())
        <h2>{{ __("Mes candidatures") }}</h2>
        <ul class="bloc dernieres">
            @foreach ($candidatures as $d)
                <li><span>{{ $d->company->company_name }}</span><b>{{ __(['pending' => 'En attente', 'refused' => 'Refusée', 'closed' => 'Poste pourvu'][$d->status]) }}</b></li>
            @endforeach
        </ul>
    @endif
@endsection
