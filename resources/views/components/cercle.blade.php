@props(['titre', 'parts', 'argent' => false, 'legende' => ''])
{{-- Répartition d'un total. parts : [['label', 'valeur', 'couleur'?]]. argent : valeurs en centimes. --}}
@php
    $total = array_sum(array_column($parts, 'valeur'));
    $afficher = fn ($v) => $argent ? number_format($v / 100, 2, ',', ' ') : $v;
    $debut = 0;
@endphp
<section class="bloc graphe">
    <h2>{{ $titre }}</h2>
    @if ($total <= 0)
        <div class="cercle-ligne"><svg class="cercle" viewBox="0 0 200 200" aria-hidden="true"><circle class="piste" cx="100" cy="100" r="80" /></svg></div>
        <p class="vide petit">{{ __("Pas encore de données.") }}</p>
    @else
        <div class="cercle-ligne">
            <svg class="cercle" viewBox="0 0 200 200" role="group" aria-label="{{ $titre }}">
                @foreach ($parts as $i => $p)
                    @php $part = $p['valeur'] / $total * 100; @endphp
                    @if ($p['valeur'] > 0)
                        <circle class="part c-{{ $p['couleur'] ?? $i + 1 }}" cx="100" cy="100" r="80" pathLength="100" tabindex="0" role="img"
                            stroke-dasharray="{{ round($part >= 100 ? 100 : max($part - .6, .3), 3) }} 100" stroke-dashoffset="{{ round(-$debut, 3) }}"
                            data-tip="{{ $p['label'] }} : {{ "\u{2066}".$afficher($p['valeur'])."\u{2069} \u{2066}(".round($part).' %)'."\u{2069}" }}" aria-label="{{ $p['label'] }} : {{ $afficher($p['valeur']) }}" />
                        @php $debut += $part; @endphp
                    @endif
                @endforeach
                @php $centre = \App\Support\Graphique::court($argent ? $total / 100 : $total); @endphp
                <text x="100" y="{{ $legende ? 102 : 110 }}" class="centre" direction="ltr" style="font-size: {{ mb_strlen($centre) > 7 ? 20 : 30 }}px">{{ $centre }}</text>
                @if ($legende)<text x="100" y="124" class="sous-centre">{{ $legende }}</text>@endif
            </svg>
            <ul class="legende">
                @foreach ($parts as $i => $p)
                    <li><i class="c-{{ $p['couleur'] ?? $i + 1 }}"></i><span>{{ $p['label'] }}</span><b><bdi dir="ltr">{{ $afficher($p['valeur']) }}</bdi></b><small><bdi dir="ltr">{{ round($p['valeur'] / $total * 100) }} %</bdi></small></li>
                @endforeach
            </ul>
        </div>
    @endif
</section>
