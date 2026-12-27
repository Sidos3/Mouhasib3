<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ArticleController extends Controller
{
    public function index(Request $request)
    {
        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $filtre = in_array($request->query('filtre'), ['bas', 'peremption'], true) ? $request->query('filtre') : '';

        return view('gestion.articles', [
            'q' => $q,
            'filtre' => $filtre,
            'articles' => $this->company($request)->articles()->where('active', true)
                ->when($q !== '', fn ($r) => $r->where(fn ($r) => $r->where('name', 'like', "%$q%")->orWhere('category', 'like', "%$q%")->orWhere('barcode', $q)))
                ->when($filtre === 'bas', fn ($r) => $r->stockBas())
                ->when($filtre === 'peremption', fn ($r) => $r->perimeBientot()->reorder('expires_at'))
                ->orderBy('name')->paginate(30)->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('gestion.article', ['article' => new Article(['track_stock' => true])]);
    }

    public function store(Request $request)
    {
        $this->company($request)->articles()->create($this->valider($request));

        return redirect()->route('articles.index')->with('success', __('Article ajouté.'));
    }

    public function edit(Request $request, int $article)
    {
        return view('gestion.article', ['article' => $this->company($request)->articles()->where('active', true)->findOrFail($article)]);
    }

    public function update(Request $request, int $article)
    {
        $data = $this->valider($request, $article);
        $vue = $request->validate(['quantite_affichee' => ['required', 'numeric']])['quantite_affichee'];

        DB::transaction(function () use ($request, $article, $data, $vue) {
            $article = $this->company($request)->articles()->where('active', true)->lockForUpdate()->findOrFail($article);
            // On applique la différence : une vente faite pendant la saisie n'est pas effacée.
            $data['quantity'] = round((float) $article->quantity + $data['quantity'] - $vue, 3);
            $article->update($data);
        });

        return redirect()->route('articles.index')->with('success', __('Article modifié.'));
    }

    /** L'article est masqué : les anciennes ventes restent lisibles. */
    public function destroy(Request $request, int $article)
    {
        $this->company($request)->articles()->findOrFail($article)->update(['active' => false, 'barcode' => null]);

        return redirect()->route('articles.index')->with('success', __('Article supprimé.'));
    }

    private function valider(Request $request, ?int $id = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'barcode' => ['nullable', 'string', 'max:50', Rule::unique('articles')->where('company_id', $this->company($request)->id)->ignore($id)],
            'sale_price' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999999'],
            'cost_price' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999'],
            'quantity' => ['nullable', 'numeric', 'decimal:0,3', 'min:0', 'max:99999999'],
            'min_quantity' => ['nullable', 'numeric', 'decimal:0,3', 'min:0', 'max:99999999'],
            'expires_at' => ['nullable', 'date_format:Y-m-d'],
        ]);

        return ['track_stock' => $request->boolean('track_stock'), 'cost_price' => $data['cost_price'] ?? 0,
            'quantity' => $data['quantity'] ?? 0, 'min_quantity' => $data['min_quantity'] ?? 0] + $data;
    }
}
