<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\Graphique;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    /** Choix définitif du rôle fournisseur, possible seulement si aucun rôle n'est encore choisi. */
    public function activate(Request $request)
    {
        abort_unless($request->user()->role === 'user', 403);
        $request->user()->update(['role' => 'fournisseur']);

        return redirect()->route('supplier.dashboard');
    }

    public function index(Request $request)
    {
        $products = $request->user()->products();
        $nombre = (clone $products)->count();
        $ruptures = (clone $products)->where('quantity', 0)->count();
        $parType = (clone $products)->toBase()->selectRaw('product_type, SUM(price * quantity) as total')->groupBy('product_type')->get()
            ->groupBy(fn ($l) => $l->product_type ?: __('Sans type'))
            ->map(fn ($l) => (int) round($l->sum(fn ($x) => (float) $x->total) * 100));

        return view('fournisseur.dashboard', [
            'nombre' => $nombre,
            'ruptures' => $ruptures,
            'disponibles' => $nombre ? (int) floor(($nombre - $ruptures) / $nombre * 100) : null,
            'partsTypes' => Graphique::parts($parType),
            'valeur' => (int) round((float) (clone $products)->sum(DB::raw('price * quantity')) * 100),
            'products' => $products->orderBy('product_name')->orderBy('id')->paginate(25),
        ]);
    }

    public function create()
    {
        return view('fournisseur.form', ['product' => new Product()]);
    }

    public function store(Request $request)
    {
        $request->user()->products()->create($this->valider($request));

        return redirect()->route('supplier.dashboard')->with('success', __('Produit ajouté.'));
    }

    public function edit(Request $request, int $product)
    {
        return view('fournisseur.form', ['product' => $request->user()->products()->findOrFail($product)]);
    }

    public function update(Request $request, int $product)
    {
        $request->user()->products()->findOrFail($product)->update($this->valider($request));

        return redirect()->route('supplier.dashboard')->with('success', __('Produit modifié.'));
    }

    public function destroy(Request $request, int $product)
    {
        $request->user()->products()->findOrFail($product)->delete();

        return redirect()->route('supplier.dashboard')->with('success', __('Produit supprimé.'));
    }

    private function valider(Request $request): array
    {
        return $request->validate([
            'product_name' => ['required', 'string', 'max:255'],
            'product_type' => ['nullable', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999'],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000000'],
        ]);
    }
}
