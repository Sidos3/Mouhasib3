@props(['titre', 'mois', 'series', 'argent' => false])
{{-- Colonnes par mois. series : [['label', 'couleur', 'valeurs' => ['AAAA-MM' => n]]]. argent : centimes. --}}
@php
    $unite = $argent ? 100 : 1;
    $max = max(0, ...array_map(fn ($s) => max(0, ...array_values($s['valeurs']) ?: [0]), $series)) / $unite;
    $plafond = \App\Support\Graphique::plafond($max);
    $afficher = fn ($v) => $argent ? number_format($v / 100, 2, ',', ' ') : $v;
@endphp
<section class="bloc graphe large">
    <div class="graphe-tete">
        <h2>{{ $titre }}</h2>
        @if (count($series) > 1)
            <ul class="legende en-ligne">
                @foreach ($series as $s)<li><i class="c-{{ $s['couleur'] }}"></i><span>{{ $s['label'] }}</span></li>@endforeach
            </ul>
        @endif
    </div>
    @if ($max <= 0)
        <p class="vide">{{ __("Pas encore de données.") }}</p>
    @else
        <div class="colonnes">
            <div class="axe" aria-hidden="true">
                @foreach ([1, .5, 0] as $n)<bdi dir="ltr">{{ \App\Support\Graphique::court($plafond * $n) }}</bdi>@endforeach
            </div>
            <div class="trace">
                @foreach ($mois as $cle => $date)
                    @php
                        $tip = $date->translatedFormat('F Y');
                        foreach ($series as $s) { $tip .= "\n".$s['label'].' : '."\u{2066}".$afficher($s['valeurs'][$cle] ?? 0)."\u{2069}"; }
                    @endphp
                    <div class="mois" tabindex="0" role="img" data-tip="{{ $tip }}" aria-label="{{ $tip }}">
                        <div class="barres">
                            @foreach ($series as $s)
                                @php $v = max(0, ($s['valeurs'][$cle] ?? 0) / $unite); @endphp
                                <i class="c-{{ $s['couleur'] }}" style="height: {{ $v > 0 ? max(1, round($v / $plafond * 100, 2)) : 0 }}%"></i>
                            @endforeach
                        </div>
                        <span class="long">{{ $date->translatedFormat('M') }}</span><span class="court">{{ $date->format('n') }}</span>
                    </div>
                @endforeach
            </div>
        </div>
        <details>
            <summary>{{ __("Voir les chiffres") }}</summary>
            <div class="tableau"><table>
                <thead><tr><th>{{ __("Mois") }}</th>@foreach ($series as $s)<th class="num">{{ $s['label'] }}</th>@endforeach</tr></thead>
                <tbody>
                @foreach ($mois as $cle => $date)
                    <tr><td>{{ $date->translatedFormat('F Y') }}</td>@foreach ($series as $s)<td class="num"><bdi dir="ltr">{{ $afficher($s['valeurs'][$cle] ?? 0) }}</bdi></td>@endforeach</tr>
                @endforeach
                </tbody>
            </table></div>
        </details>
    @endif
</section>
