@props(['titre', 'taux', 'detail'])
{{-- Un pourcentage dans un cercle. taux null : rien à mesurer. --}}
<section class="bloc graphe jauge">
    <h2>{{ $titre }}</h2>
    <svg class="cercle" viewBox="0 0 200 200" role="img" aria-label="{{ $titre }} : {{ $taux === null ? '—' : $taux.' %' }}">
        <circle class="piste" cx="100" cy="100" r="80" />
        @if ($taux > 0)<circle class="part c-1" cx="100" cy="100" r="80" pathLength="100" stroke-dasharray="{{ min($taux, 100) }} 100" stroke-linecap="round" />@endif
        <text x="100" y="112" class="centre" direction="ltr" style="font-size: 34px">{{ $taux === null ? '—' : $taux.' %' }}</text>
    </svg>
    <p>{{ $detail }}</p>
</section>
