@extends('layouts.compta')
@section('title', $journal->exists ? __("Modifier l'écriture") : __('Nouvelle écriture'))
@section('content')
    @php
        $lignes = old('lignes', $journal->exists
            ? $journal->entries->map(fn ($e) => [
                'compte_id' => $e->compte_id,
                'debit' => $e->debit > 0 ? $e->debit : '',
                'credit' => $e->credit > 0 ? $e->credit : '',
            ])->all()
            : []);
        $lignes = array_pad(array_values(array_filter((array) $lignes, 'is_array')), 2, []);
    @endphp
    <div class="titre"><h1>{{ $journal->exists ? __("Modifier l'écriture") : __('Nouvelle écriture') }}</h1></div>

    @if ($comptes->isEmpty())
        <div class="bloc vide">{{ __('Le plan comptable est vide.') }} <a href="{{ route('comptes.index') }}">{{ __("Ajoutez d'abord des comptes.") }}</a></div>
    @else
    <form id="ecriture" method="POST" action="{{ $journal->exists ? route('journals.update', $journal) : route('journals.store') }}">
        @csrf
        @if ($journal->exists) @method('PUT') @endif
        <div class="bloc champs">
            <div><label for="date">{{ __("Date") }}</label><input type="date" id="date" name="date" required value="{{ old('date', $journal->date?->format('Y-m-d')) }}"></div>
            <div><label for="code_journal">{{ __("Journal") }}</label>
                <select id="code_journal" name="code_journal" required>
                    @foreach (\App\Models\Journal::CODES as $code => $nom)
                        <option value="{{ $code }}" @selected(old('code_journal', $journal->code_journal) === $code)>{{ __($nom) }}</option>
                    @endforeach
                </select></div>
            <div><label for="libelle">{{ __("Libellé") }}</label><input id="libelle" name="libelle" required maxlength="255" value="{{ old('libelle', $journal->libelle) }}"></div>
        </div>
        <div class="tableau">
            <table>
                <thead><tr><th>{{ __("Compte") }}</th><th class="num">{{ __("Débit") }}</th><th class="num">{{ __("Crédit") }}</th><th></th></tr></thead>
                <tbody id="lignes">
                @foreach ($lignes as $i => $l)
                    <tr>
                        <td><select name="lignes[{{ $i }}][compte_id]" aria-label="{{ __("Compte") }}">
                            <option value="">{{ __("Choisir un compte") }}</option>
                            @foreach ($comptes as $c)
                                <option value="{{ $c->id }}" @selected(($l['compte_id'] ?? '') == $c->id)>{{ $c->numero_compte }} – {{ $c->nom }}</option>
                            @endforeach
                        </select></td>
                        <td><input class="num debit" type="number" min="0" step="0.01" name="lignes[{{ $i }}][debit]" aria-label="{{ __("Débit") }}" value="{{ $l['debit'] ?? '' }}"></td>
                        <td><input class="num credit" type="number" min="0" step="0.01" name="lignes[{{ $i }}][credit]" aria-label="{{ __("Crédit") }}" value="{{ $l['credit'] ?? '' }}"></td>
                        <td><button type="button" class="btn danger petit retirer" aria-label="{{ __("Retirer la ligne") }}">✕</button></td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot><tr><td><button type="button" class="btn clair petit" id="ajouter">{{ __("Ajouter une ligne") }}</button></td>
                    <td class="num" id="total-debit"></td><td class="num" id="total-credit"></td><td></td></tr></tfoot>
            </table>
        </div>
        <p id="etat" aria-live="polite"></p>
        <div class="actions">
            <button class="btn" id="enregistrer">{{ __("Enregistrer") }}</button>
            <a class="btn clair" href="{{ route('journals.index') }}">{{ __("Annuler") }}</a>
        </div>
    </form>
    <script>
        const corps = document.getElementById('lignes');
        let suivant = corps.rows.length;
        const format = c => '\u2066' + (c / 100).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + '\u2069';
        const somme = nom => [...corps.querySelectorAll('.' + nom)].reduce((t, i) => t + Math.round((parseFloat(i.value) || 0) * 100), 0);

        // Le serveur refait toujours ce contrôle ; ici, c'est une aide à la saisie.
        function calculer() {
            const debit = somme('debit'), credit = somme('credit'), ok = debit === credit && debit > 0;
            document.getElementById('total-debit').textContent = format(debit);
            document.getElementById('total-credit').textContent = format(credit);
            const etat = document.getElementById('etat');
            etat.textContent = ok ? @js(__('Écriture équilibrée.')) : @js(__('Écart à corriger :')) + ' ' + format(Math.abs(debit - credit));
            etat.className = ok ? 'positif' : 'negatif';
            document.getElementById('enregistrer').disabled = !ok;
        }
        corps.addEventListener('input', e => {
            const autre = e.target.classList.contains('debit') ? '.credit' : e.target.classList.contains('credit') ? '.debit' : null;
            if (autre && e.target.value) e.target.closest('tr').querySelector(autre).value = '';
            calculer();
        });
        corps.addEventListener('click', e => {
            if (e.target.closest('.retirer') && corps.rows.length > 2) { e.target.closest('tr').remove(); calculer(); }
        });
        document.getElementById('ajouter').addEventListener('click', () => {
            const ligne = corps.rows[0].cloneNode(true);
            ligne.querySelectorAll('select, input').forEach(champ => {
                champ.name = champ.name.replace(/\[\d+\]/, '[' + suivant + ']');
                champ.value = '';
            });
            suivant++;
            corps.append(ligne);
            ligne.querySelector('select').focus();
        });
        calculer();
    </script>
    @endif
@endsection
