@props(['comptable'])
<div class="fiche-tete">
    <span class="rond c-3"><x-icone nom="calcul" /></span>
    <div>
        <strong>{{ $comptable->username }}</strong>
        <small>{{ $comptable->city ?? '—' }}@if ($comptable->experience !== null) · {{ __("Années d'expérience") }} : {{ $comptable->experience }}@endif</small>
    </div>
</div>
@if ($comptable->bio)<p class="mot">{{ $comptable->bio }}</p>@endif
