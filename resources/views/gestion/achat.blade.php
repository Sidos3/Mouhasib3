@extends('layouts.compta')
@section('title', __("Nouvel achat"))
@section('content')
    <div class="titre"><h1>{{ __("Nouvel achat") }}</h1><a class="btn clair" href="{{ route('articles.create') }}">{{ __("Ajouter un article") }}</a></div>
    <form class="bloc" method="POST" action="{{ route('achats.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="champs">
            <div><label for="date">{{ __("Date") }}</label><input type="date" id="date" name="date" required max="{{ now()->toDateString() }}" value="{{ old('date', now()->toDateString()) }}"></div>
            <div><label for="contact_id">{{ __("Fournisseur") }}</label><select id="contact_id" name="contact_id"><option value="">—</option>@foreach ($fournisseurs as $f)<option value="{{ $f->id }}" @selected(old('contact_id') == $f->id)>{{ $f->name }}</option>@endforeach</select></div>
            <div><label for="method">{{ __("Paiement") }}</label><select id="method" name="method">@foreach (\App\Models\Operation::MOYENS as $cle => $nom)<option value="{{ $cle }}" @selected(old('method') === $cle)>{{ __($nom) }}</option>@endforeach</select></div>
            <div><label for="recu">{{ __("Montant payé (vide = tout)") }}</label><input type="number" id="recu" name="recu" min="0" step="0.01" value="{{ old('recu') }}"></div>
        </div>
        <p class="aide">{{ __("Pour acheter à crédit, choisissez le fournisseur et indiquez seulement ce que vous payez maintenant.") }} <a href="{{ route('contacts.index', ['type' => 'fournisseur']) }}">{{ __("Ajouter un fournisseur") }}</a></p>
        <div class="tableau"><table>
            <thead><tr><th>{{ __("Article") }}</th><th>{{ __("Quantité") }}</th><th>{{ __("Prix d'achat à l'unité") }}</th></tr></thead>
            <tbody id="lignes-achat">
            @foreach (is_array(old('lignes')) ? array_pad(array_values(old('lignes')), 3, []) : [[], [], []] as $i => $l)
                <tr>
                    <td><select name="lignes[{{ $i }}][article_id]" aria-label="{{ __("Article") }}" onchange="const p = this.closest('tr').querySelector('[data-prix]'); if (! p.value) p.value = this.selectedOptions[0].dataset.cout || ''"><option value="">—</option>@foreach ($articles as $a)<option value="{{ $a->id }}" data-cout="{{ (float) $a->cost_price ?: '' }}" @selected(($l['article_id'] ?? null) == $a->id)>{{ $a->name }}</option>@endforeach</select></td>
                    <td><input type="number" name="lignes[{{ $i }}][quantity]" min="0.001" step="0.001" aria-label="{{ __("Quantité") }}" value="{{ $l['quantity'] ?? '' }}"></td>
                    <td><input type="number" data-prix name="lignes[{{ $i }}][unit_price]" min="0" step="0.01" aria-label="{{ __("Prix d'achat à l'unité") }}" value="{{ $l['unit_price'] ?? '' }}"></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        <div class="actions"><button class="btn">{{ __("Enregistrer") }}</button>
            <button type="button" class="btn clair" onclick="const t = document.getElementById('lignes-achat'), r = t.rows[0].cloneNode(true), n = t.rows.length; r.querySelectorAll('select,input').forEach(e => { e.name = e.name.replace(/\d+/, n); e.value = ''; }); t.append(r)">{{ __("Ajouter une ligne") }}</button></div>
    </form>
@endsection
