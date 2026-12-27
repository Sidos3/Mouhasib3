<?php

namespace App\Http\Controllers;

use App\Models\Compte;
use App\Services\Gestion;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CompteController extends Controller
{
    public function index(Request $request)
    {
        $comptes = $this->company($request)->comptes()->withCount('entries')->orderBy('numero_compte')->get();

        return view('admin.comptes.index', ['comptes' => $comptes, 'compte' => new Compte()]);
    }

    public function store(Request $request)
    {
        $this->company($request)->comptes()->create($this->valider($request));

        return redirect()->route('comptes.index')->with('success', __('Compte ajouté.'));
    }

    public function edit(Request $request, int $compte)
    {
        return view('admin.comptes.edit', ['compte' => $this->company($request)->comptes()->findOrFail($compte)]);
    }

    public function update(Request $request, int $compte)
    {
        $compte = $this->company($request)->comptes()->findOrFail($compte);
        $data = $this->valider($request, $compte);
        // La caisse et les dettes sont lues par numéro de compte : le changer fausserait les soldes.
        if (isset(Gestion::COMPTES[$compte->numero_compte]) && $compte->numero_compte !== $data['numero_compte'] && $compte->entries()->exists()) {
            return redirect()->back()->withInput()->with('error', __("Ce compte est utilisé par les opérations automatiques : son numéro ne peut pas changer."));
        }
        $compte->update($data);

        return redirect()->route('comptes.index')->with('success', __('Compte modifié.'));
    }

    public function destroy(Request $request, int $compte)
    {
        $compte = $this->company($request)->comptes()->findOrFail($compte);

        if ($compte->entries()->exists()) {
            return redirect()->route('comptes.index')
                ->with('error', __('Ce compte contient des écritures et ne peut pas être supprimé.'));
        }

        $compte->delete();

        return redirect()->route('comptes.index')->with('success', __('Compte supprimé.'));
    }

    private function valider(Request $request, ?Compte $compte = null): array
    {
        $data = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(Compte::TYPES)],
            'classe' => ['required', 'integer', Rule::in(array_keys(Compte::CLASSES))],
            'numero_compte' => ['required', 'string', 'max:20', 'regex:/^[0-9]+$/',
                Rule::unique('comptes')->where('company_id', $this->company($request)->id)->ignore($compte)],
        ], [
            'numero_compte.regex' => __('Le numéro de compte ne doit contenir que des chiffres.'),
            'numero_compte.unique' => __('Ce numéro de compte existe déjà dans cette entreprise.'),
        ]);

        // Le compte de résultat s'appuie sur la classe : elle doit être cohérente.
        if ($data['numero_compte'][0] !== (string) $data['classe']) {
            throw ValidationException::withMessages([
                'numero_compte' => __('Le numéro doit commencer par :classe, le chiffre de sa classe.', ['classe' => $data['classe']]),
            ]);
        }

        $attendu = [6 => 'Dépense', 7 => 'Revenu'][(int) $data['classe']] ?? null;
        if ($attendu ? $data['type'] !== $attendu : in_array($data['type'], ['Dépense', 'Revenu'])) {
            throw ValidationException::withMessages([
                'type' => __('Le type ne correspond pas à la classe (classe 6 : Dépense, classe 7 : Revenu).'),
            ]);
        }

        return $data;
    }
}
