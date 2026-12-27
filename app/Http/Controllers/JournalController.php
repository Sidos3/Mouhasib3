<?php

namespace App\Http\Controllers;

use App\Http\Requests\JournalRequest;
use App\Models\Journal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class JournalController extends Controller
{
    public function index(Request $request)
    {
        $journals = $this->filtre($request)->with('entries.compte')
            ->orderByDesc('date')->orderByDesc('id')
            ->paginate(25)->withQueryString();

        return view('comptable.journals.index', compact('journals'));
    }

    public function create(Request $request)
    {
        return view('comptable.journals.form', [
            'journal' => new Journal(['date' => now()->toDateString()]),
            'comptes' => $this->company($request)->comptes()->orderBy('numero_compte')->get(),
        ]);
    }

    public function store(JournalRequest $request)
    {
        DB::transaction(function () use ($request) {
            $journal = $this->company($request)->journals()
                ->create($request->entete() + ['user_id' => $request->user()->id]);
            $journal->entries()->createMany($request->lignesValidees());
        });

        return redirect()->route('journals.index')->with('success', __('Écriture enregistrée.'));
    }

    public function edit(Request $request, int $journal)
    {
        return view('comptable.journals.form', [
            'journal' => $this->company($request)->journals()->where('automatic', false)->with('entries')->findOrFail($journal),
            'comptes' => $this->company($request)->comptes()->orderBy('numero_compte')->get(),
        ]);
    }

    public function update(JournalRequest $request, int $journal)
    {
        $journal = $this->company($request)->journals()->where('automatic', false)->findOrFail($journal);

        DB::transaction(function () use ($request, $journal) {
            $journal->update($request->entete());
            $journal->entries()->delete();
            $journal->entries()->createMany($request->lignesValidees());
        });

        return redirect()->route('journals.index')->with('success', __('Écriture modifiée.'));
    }

    public function destroy(Request $request, int $journal)
    {
        // Une écriture automatique s'annule depuis son opération.
        $this->company($request)->journals()->where('automatic', false)->findOrFail($journal)->delete();

        return redirect()->route('journals.index')->with('success', __('Écriture supprimée.'));
    }

    /** Export CSV lisible par Excel (séparateur ";" et BOM UTF-8). */
    public function export(Request $request)
    {
        $query = $this->filtre($request)->with('entries.compte')->orderBy('date')->orderBy('id');

        return response()->streamDownload(function () use ($query) {
            $sortie = fopen('php://output', 'w');
            fwrite($sortie, "\xEF\xBB\xBF");
            fputcsv($sortie, array_map(fn ($t) => __($t), ['Date', 'Écriture', 'Journal', 'N° compte', 'Compte', 'Libellé', 'Débit', 'Crédit']), ';');
            foreach ($query->lazy(200) as $journal) {
                foreach ($journal->entries as $e) {
                    fputcsv($sortie, [
                        $journal->date->format('d/m/Y'), $journal->id, __(Journal::CODES[$journal->code_journal]),
                        $e->compte->numero_compte, $this->texteCsv($e->compte->nom), $this->texteCsv($journal->libelle),
                        str_replace('.', ',', $e->debit), str_replace('.', ',', $e->credit),
                    ], ';');
                }
            }
            fclose($sortie);
        }, 'journal.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filtre(Request $request)
    {
        $filtres = $request->validate([
            'code' => ['nullable', Rule::in(array_keys(Journal::CODES))],
            'mois' => ['nullable', 'date_format:Y-m'],
        ]);

        return $this->company($request)->journals()
            ->when($filtres['code'] ?? null, fn ($q, $code) => $q->where('code_journal', $code))
            ->when($filtres['mois'] ?? null, fn ($q, $mois) => $q
                ->whereYear('date', substr($mois, 0, 4))
                ->whereMonth('date', substr($mois, 5, 2)));
    }

    /** Empêche Excel d'interpréter un texte saisi comme une formule. */
    private function texteCsv(string $texte): string
    {
        return preg_match('/^[=+\-@\t\r]/', $texte) ? "'".$texte : $texte;
    }
}
