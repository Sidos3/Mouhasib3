@props(['icone', 'titre', 'couleur' => 1])
<div class="carte indicateur">
    <div class="rond c-{{ $couleur }}" aria-hidden="true">
        <svg viewBox="0 0 24 24">
            @switch($icone)
                @case('hausse')<path d="M4 16l5-5 4 4 7-8M15 7h5v5" />@break
                @case('baisse')<path d="M4 8l5 5 4-4 7 8M15 17h5v-5" />@break
                @case('gain')<path d="M12 4v16M16 7.500c-1-1-2.500-1.500-4-1.500-2.200 0-4 1-4 3s1.800 2.700 4 3 4 1 4 3-1.800 3-4 3c-1.500 0-3-.5-4-1.500" />@break
                @case('banque')<path d="M4 10l8-6 8 6M5 20h14M7 10v7M12 10v7M17 10v7" />@break
                @case('gens')<path d="M9 11a3.500 3.500 0 100-7 3.500 3.500 0 000 7zM3 20c0-3.500 2.500-6 6-6s6 2.500 6 6M16 4.500a3.500 3.500 0 010 6M18 14.500c2 .8 3 2.800 3 5.500" />@break
                @case('entreprise')<path d="M5 20V5h9v15M14 10h5v10M3 20h18M8 9h3M8 13h3M8 17h3" />@break
                @case('nouveau')<path d="M12 5v14M5 12h14" />@break
                @case('attente')<path d="M12 21a9 9 0 100-18 9 9 0 000 18zM12 7v5l3 2" />@break
                @case('boite')<path d="M4 8l8-4 8 4v8l-8 4-8-4zM4 8l8 4 8-4M12 12v8" />@break
                @case('alerte')<path d="M12 4l9 16H3zM12 10v4M12 17v.1" />@break
            @endswitch
        </svg>
    </div>
    <div><span>{{ $titre }}</span>{{ $slot }}</div>
</div>
