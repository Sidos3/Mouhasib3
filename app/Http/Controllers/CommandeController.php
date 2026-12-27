<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Operation;
use App\Models\User;
use App\Services\Gestion;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CommandeController extends Controller
{
    // ----- Côté entreprise -----

    public function index(Request $request)
    {
        $company = $this->company($request);
        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';

        return view('gestion.commandes', [
            'q' => $q,
            'commandes' => $company->commandes()->with('fournisseur', 'lines')->latest('id')->paginate(10)->withQueryString(),
            'manquants' => $company->articles()->stockBas()->orderBy('quantity')->limit(12)->pluck('name'),
            'fournisseurs' => $this->fournisseurs()
                ->whereHas('products', fn ($r) => $r->enVente()->when($q !== '', fn ($r) => $r->where(fn ($r) => $r->where('product_name', 'like', "%$q%")->orWhere('product_type', 'like', "%$q%"))))
                ->withCount(['products' => fn ($r) => $r->enVente()])->orderBy('username')->limit(60)->get(),
        ]);
    }

    public function create(Request $request, int $fournisseur)
    {
        $fournisseur = $this->fournisseurs()->findOrFail($fournisseur);

        return view('gestion.commander', [
            'fournisseur' => $fournisseur,
            'produits' => $fournisseur->products()->enVente()->orderBy('product_name')->get(),
            'token' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request, int $fournisseur)
    {
        $fournisseur = $this->fournisseurs()->findOrFail($fournisseur);
        $d = $request->validate([
            'token' => ['required', 'uuid'],
            'message' => ['nullable', 'string', 'max:500'],
            'quantites' => ['required', 'array'],
            'quantites.*' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
        ]);
        Commande::passer($this->company($request), $fournisseur, array_filter($d['quantites']), $d['token'], $d['message'] ?? null);

        return redirect()->route('commandes.index')->with('success', __('Commande envoyée au fournisseur.'));
    }

    public function annuler(Request $request, int $commande)
    {
        $this->company($request)->commandes()->findOrFail($commande)->changer('pending', 'cancelled');

        return redirect()->route('commandes.index')->with('success', __('Commande annulée.'));
    }

    public function reception(Request $request, int $commande)
    {
        $company = $this->company($request);

        return view('gestion.reception', [
            'commande' => $company->commandes()->where('status', 'accepted')->with('lines', 'fournisseur')->findOrFail($commande),
            'articles' => $company->articles()->where('active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function recevoir(Request $request, Gestion $gestion, int $commande)
    {
        $company = $this->company($request);
        $commande = $company->commandes()->with('lines', 'fournisseur')->findOrFail($commande);
        $regles = [
            'method' => ['required', Rule::in(array_keys(Operation::MOYENS))],
            'recu' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999'],
        ];
        foreach ($commande->lines as $l) {
            $regles["lignes.{$l->id}.article_id"] = ['nullable', 'integer', Rule::exists('articles', 'id')->where('company_id', $company->id)->where('active', true)];
            $regles["lignes.{$l->id}.sale_price"] = ['nullable', "required_without:lignes.{$l->id}.article_id", 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999999'];
        }
        $commande->recevoir($gestion, $request->user(), $request->validate($regles, [], collect($regles)->keys()
            ->mapWithKeys(fn ($c) => [$c => str_ends_with($c, 'sale_price') ? __('prix de vente du nouvel article') : __('validation.attributes.'.$c)])->filter(fn ($v) => ! str_starts_with($v, 'validation.'))->all()));

        return redirect()->route('commandes.index')->with('success', __('Achat enregistré et stock mis à jour.'));
    }

    // ----- Côté fournisseur -----

    public function recues(Request $request)
    {
        return view('fournisseur.commandes', [
            'commandes' => Commande::where('fournisseur_user_id', $request->user()->id)->with('company.admin', 'lines')
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")->latest('id')->paginate(20),
        ]);
    }

    public function repondre(Request $request, int $commande)
    {
        $request->validate(['reponse' => ['required', 'in:accepter,refuser']]);
        $commande = Commande::where('fournisseur_user_id', $request->user()->id)->with('lines')->findOrFail($commande);
        $request->reponse === 'accepter' ? $commande->accepter() : $commande->changer('pending', 'refused');

        return redirect()->route('supplier.commandes')->with('success', $request->reponse === 'accepter' ? __('Commande acceptée.') : __('Commande refusée.'));
    }

    private function fournisseurs()
    {
        return User::where('role', 'fournisseur')->where('is_confirmed', true);
    }
}
