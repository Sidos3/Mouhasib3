@extends('layouts.compta')
@section('title', __("Clôture de caisse"))
@section('content')
    @php($c = fn ($m) => \App\Services\Comptabilite::centimes($m))
    <div class="titre"><h1>{{ __("Clôture de caisse") }}</h1></div>
    <div class="cartes">
        <x-indicateur icone="banque" :titre="__('Argent attendu dans la caisse')" couleur="1"><strong @class(['negatif' => $attendu < 0])><x-montant :centimes="$attendu" zero /></strong></x-indicateur>
        @foreach ($ventes as $v)
            <x-indicateur icone="gens" :titre="__('Ventes').' · '.($v[0]->user?->username ?? '—').' ('.$v->count().')'" couleur="3"><strong><x-montant :centimes="$v->sum(fn ($o) => $c($o->total))" zero /></strong></x-indicateur>
        @endforeach
    </div>
    <form class="bloc" method="POST" action="{{ route('cloture.store') }}" onsubmit="return confirm(@js(__('Clôturer la caisse avec ce montant ?')))">
        @csrf
        <p>{{ __("Comptez l'argent présent dans la caisse. Le programme enregistre l'écart, s'il y en a un.") }}</p>
        <div class="champs">
            <div><label for="compte">{{ __("Argent compté") }}</label><input type="number" id="compte" name="compte" min="0" step="0.01" required value="{{ old('compte') }}"></div>
            <div><label for="depot">{{ __("Déposé en banque (facultatif)") }}</label><input type="number" id="depot" name="depot" min="0" step="0.01" value="{{ old('depot') }}"></div>
            <div><label for="retrait">{{ __("Pris par le propriétaire (facultatif)") }}</label><input type="number" id="retrait" name="retrait" min="0" step="0.01" value="{{ old('retrait') }}"></div>
            <div><label for="note">{{ __("Note (facultatif)") }}</label><input id="note" name="note" maxlength="255" value="{{ old('note') }}"></div>
        </div>
        <button class="btn" style="margin-top: 14px">{{ __("Clôturer la caisse") }}</button>
    </form>
    <div class="tableau"><table>
        <thead><tr><th>{{ __("Date") }}</th><th>{{ __("Par") }}</th><th class="num">{{ __("Attendu") }}</th><th class="num">{{ __("Compté") }}</th><th class="num">{{ __("Écart") }}</th><th class="num">{{ __("Déposé") }}</th><th class="num">{{ __("Pris") }}</th><th>{{ __("Note") }}</th></tr></thead>
        <tbody>
        @forelse ($clotures as $x)
            @php($ecart = $c($x->counted) - $c($x->expected))
            <tr><td><bdi>{{ $x->created_at->format('d/m/Y H:i') }}</bdi></td><td>{{ $x->user?->username ?? '—' }}</td><td class="num"><x-montant :centimes="$c($x->expected)" zero /></td><td class="num"><x-montant :centimes="$c($x->counted)" zero /></td>
                <td @class(['num', 'negatif' => $ecart < 0, 'positif' => $ecart > 0])><x-montant :centimes="$ecart" zero /></td><td class="num"><x-montant :centimes="$c($x->deposited)" zero /></td><td class="num"><x-montant :centimes="$c($x->withdrawn)" zero /></td><td>{{ $x->note }}</td></tr>
        @empty
            <tr><td colspan="8" class="vide">{{ __("Aucune clôture pour le moment.") }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $clotures->links() }}
@endsection
