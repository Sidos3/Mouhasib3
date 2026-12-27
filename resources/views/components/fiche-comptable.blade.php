@props(['comptable'])
<div class="fiche-tete">
    <span class="rond c-3"><x-icone nom="calcul" /></span>
    <div>
        <strong>{{ $comptable->username }}</strong>
        <small>{{ $comptable->city ?? '—' }}@if ($comptable->experience !== null) · {{ __("Années d'expérience") }} : {{ $comptable->experience }}@endif</small>
        @if ($comptable->avis->isNotEmpty())<small class="etoiles"><bdi>★ {{ number_format($comptable->avis->avg('stars'), 1, ',', '') }} / 5</bdi> ({{ $comptable->avis->count() }})</small>@endif
    </div>
</div>
@if ($comptable->bio)<p class="mot">{{ $comptable->bio }}</p>@endif
