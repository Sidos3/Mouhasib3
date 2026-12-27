<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Contact;
use App\Models\Operation;
use App\Services\Comptabilite;
use App\Services\Gestion;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class GestionController extends Controller
{
    public function __construct(private Gestion $gestion)
    {
    }

    /** Accueil de l'entreprise : que voulez-vous faire ? + résumé du jour. */
    public function espace(Request $request)
    {
        $company = $this->company($request);
        $ventes = $company->operations()->where('type', 'vente')->whereNull('cancelled_at')->whereDate('date', now());
        $dettes = $this->dettes($company, 'client');

        return view('gestion.espace', [
            'candidatures' => $company->comptable_user_id ? 0 : $company->workRequests()->where('status', 'pending')->where('sender', 'comptable')->count(),
            'acceptees' => $company->commandes()->where('status', 'accepted')->count(),
            'total' => Comptabilite::centimes((clone $ventes)->sum('total')),
            'nombre' => (clone $ventes)->count(),
            'marge' => Comptabilite::centimes(DB::table('operation_lines')->whereIn('operation_id', (clone $ventes)->select('id'))
                ->sum(DB::raw('total - unit_cost * quantity'))),
            'dettes' => $dettes->sum('dette'),
            'vendeurs' => (clone $ventes)->with('user')->get()->groupBy('user_id')
                ->map(fn ($v) => ['nom' => $v[0]->user?->username ?? '—', 'total' => $v->sum(fn ($o) => Comptabilite::centimes($o->total))])->sortByDesc('total'),
            'bas' => $company->articles()->stockBas()->orderBy('quantity')->limit(5)->get(),
            'nbBas' => $company->articles()->stockBas()->count(),
            'perimes' => $company->articles()->perimeBientot()->orderBy('expires_at')->limit(5)->get(),
            'nbPerimes' => $company->articles()->perimeBientot()->count(),
        ]);
    }

    // ----- Vente -----

    public function caisse(Request $request)
    {
        $company = $this->company($request);

        return view('gestion.caisse', [
            // Le prix d'achat n'est jamais envoyé au vendeur.
            'articles' => $company->articles()->where('active', true)->orderBy('name')->get()->map(fn ($a) => [
                'id' => $a->id, 'nom' => $a->name, 'categorie' => $a->category, 'code' => $a->barcode,
                'prix' => Comptabilite::centimes($a->sale_price), 'stock' => $a->track_stock ? (float) $a->quantity : null,
            ]),
            'clients' => $company->contacts()->where('type', 'client')->orderBy('name')->get(['id', 'name', 'phone']),
            'token' => (string) Str::uuid(),
        ]);
    }

    public function vendre(Request $request)
    {
        $company = $this->company($request);
        $d = $request->validate($this->regles($request, 'client') + [
            'lignes' => ['required', 'array', 'min:1', 'max:200'],
            'lignes.*.article_id' => ['required', 'integer'],
            'lignes.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'min:0.001', 'max:99999999'],
            'recu' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999'],
            'client_nom' => ['nullable', 'string', 'max:255'],
            'client_tel' => ['nullable', 'string', 'max:20'],
            'hors_ligne' => ['nullable', 'date'],
        ]);
        if (isset($d['hors_ligne'])) {
            // Vente faite sans Internet : elle garde sa date si elle est récente.
            $quand = Carbon::parse($d['hors_ligne'])->timezone(config('app.timezone'));
            $d['date'] = ($quand->isBetween(now()->subDays(30), now()) ? $quand : now())->toDateString();
            $d['note'] = __('Vente sans Internet');
        }

        $vente = DB::transaction(function () use ($company, $request, $d) {
            if (empty($d['contact_id']) && ! empty($d['client_nom']) && ! $company->operations()->where('token', $d['token'])->exists()) {
                // Même téléphone (ou même nom sans téléphone) : même client.
                $tel = $d['client_tel'] ?? null;
                $d['contact_id'] = $company->contacts()->firstOrCreate(['type' => 'client', 'phone' => $tel] + ($tel ? [] : ['name' => $d['client_nom']]), ['name' => $d['client_nom']])->id;
            }

            return $this->gestion->vendre($company, $request->user(), $d);
        });

        $rendu = isset($d['recu']) ? Comptabilite::centimes($d['recu']) - Comptabilite::centimes($vente->total) : 0;

        if ($request->expectsJson()) {
            $request->session()->flash('rendu', max(0, $rendu));

            return response()->json(['recu' => route('caisse.recu', $vente->id)]);
        }

        return redirect()->route('caisse.recu', $vente->id)->with('rendu', max(0, $rendu));
    }

    public function recu(Request $request, int $operation)
    {
        return view('gestion.recu', ['vente' => $this->company($request)->operations()->where('type', 'vente')
            ->with('lines', 'contact', 'user')->findOrFail($operation)]);
    }

    // ----- Achats, dépenses et historique -----

    public function operations(Request $request)
    {
        $type = array_key_exists((string) $request->string('type'), Operation::TYPES) ? (string) $request->string('type') : '';

        return view('gestion.operations', [
            'type' => $type,
            'operations' => $this->company($request)->operations()->with('contact', 'user')
                ->when($type !== '', fn ($q) => $q->where('type', $type))->orderByDesc('id')->paginate(30)->withQueryString(),
        ]);
    }

    public function achat(Request $request)
    {
        $company = $this->company($request);

        return view('gestion.achat', [
            'articles' => $company->articles()->where('active', true)->orderBy('name')->get(['id', 'name', 'cost_price']),
            'fournisseurs' => $company->contacts()->where('type', 'fournisseur')->orderBy('name')->get(),
            'token' => (string) Str::uuid(),
        ]);
    }

    public function acheter(Request $request)
    {
        // Les lignes laissées vides sont ignorées.
        $lignes = is_array($request->lignes) ? array_values(array_filter($request->lignes, fn ($l) => ! empty($l['article_id']))) : [];
        $request->merge(['lignes' => $lignes]);
        $d = $request->validate($this->regles($request, 'fournisseur') + [
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'lignes' => ['required', 'array', 'min:1', 'max:200'],
            'lignes.*.article_id' => ['required', 'integer'],
            'lignes.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'min:0.001', 'max:99999999'],
            'lignes.*.unit_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999'],
            'recu' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999'],
        ]);
        $this->gestion->acheter($this->company($request), $request->user(), $d);

        return redirect()->route('operations.index')->with('success', __('Achat enregistré et stock mis à jour.'));
    }

    public function depense()
    {
        return view('gestion.depense', ['token' => (string) Str::uuid()]);
    }

    public function depenser(Request $request)
    {
        $d = $request->validate($this->regles($request, null) + [
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'compte' => ['required', Rule::in(Gestion::DEPENSES)],
            'montant' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999999'],
            'note' => ['nullable', 'string', 'max:150'],
        ]);
        $this->gestion->depenser($this->company($request), $request->user(), $d);

        return redirect()->route('operations.index')->with('success', __('Dépense enregistrée.'));
    }

    public function annuler(Request $request, int $operation)
    {
        $this->gestion->annuler($this->company($request)->operations()->findOrFail($operation), $request->user());

        return redirect()->back()->with('success', __('Opération annulée.'));
    }

    // ----- Clients, fournisseurs et dettes -----

    public function contacts(Request $request)
    {
        $type = $this->typeContact($request);

        return view('gestion.contacts', ['type' => $type, 'contacts' => $this->dettes($this->company($request), $type)]);
    }

    public function ajouterContact(Request $request)
    {
        $type = $this->typeContact($request);
        $this->company($request)->contacts()->create($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]) + ['type' => $type]);

        return redirect()->route('contacts.index', ['type' => $type])->with('success', __('Contact ajouté.'));
    }

    public function contact(Request $request, int $contact)
    {
        $contact = $this->trouverContact($request, $contact);

        return view('gestion.contact', [
            'contact' => $contact,
            'dette' => $contact->dette(),
            'operations' => $contact->operations()->orderByDesc('id')->paginate(30),
            'token' => (string) Str::uuid(),
        ]);
    }

    public function payer(Request $request, int $contact)
    {
        $contact = $this->trouverContact($request, $contact);
        $d = $request->validate($this->regles($request, null) + ['montant' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999999']]);
        $this->gestion->payer($contact, $request->user(), $d);

        return redirect()->route('contacts.show', $contact->id)->with('success', __('Paiement enregistré.'));
    }

    public function ancienneDette(Request $request, int $contact)
    {
        $d = $request->validate([
            'token' => ['required', 'uuid'],
            'ancienne' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999999'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        $this->gestion->reprendreDette($this->trouverContact($request, $contact), $request->user(), ['montant' => $d['ancienne']] + $d);

        return redirect()->route('contacts.show', $contact)->with('success', __('Ancienne dette ajoutée.'));
    }

    // ----- Clôture de caisse -----

    public function cloture(Request $request)
    {
        $company = $this->company($request);
        $derniere = $company->closings()->latest('id')->first();

        return view('gestion.cloture', [
            'attendu' => $this->gestion->caisse($company),
            'clotures' => $company->closings()->with('user')->latest('id')->paginate(15),
            'ventes' => $company->operations()->with('user')->where('type', 'vente')->whereNull('cancelled_at')
                ->when($derniere, fn ($q) => $q->where('created_at', '>', $derniere->created_at))->get()->groupBy('user_id'),
        ]);
    }

    public function cloturer(Request $request)
    {
        $montant = ['numeric', 'decimal:0,2', 'min:0', 'max:999999999'];
        $d = $request->validate(['compte' => ['required', ...$montant], 'depot' => ['nullable', ...$montant], 'retrait' => ['nullable', ...$montant], 'note' => ['nullable', 'string', 'max:255']]);
        $this->gestion->cloturer($this->company($request), $request->user(), $d['compte'], $d['depot'] ?? 0, $d['retrait'] ?? 0, $d['note'] ?? null);

        return redirect()->route('cloture.index')->with('success', __('Caisse clôturée.'));
    }

    // ----- Outils -----

    private function regles(Request $request, ?string $contact): array
    {
        return [
            'token' => ['required', 'uuid'],
            'method' => ['required', Rule::in(array_keys(Operation::MOYENS))],
        ] + ($contact ? ['contact_id' => ['nullable', 'integer',
            Rule::exists('contacts', 'id')->where('company_id', $this->company($request)->id)->where('type', $contact)]] : []);
    }

    /** Le vendeur ne voit que les clients. */
    private function typeContact(Request $request): string
    {
        return $request->input('type') === 'fournisseur' && $request->user()->role !== 'vendeur' ? 'fournisseur' : 'client';
    }

    private function trouverContact(Request $request, int $id): Contact
    {
        return $this->company($request)->contacts()
            ->when($request->user()->role === 'vendeur', fn ($q) => $q->where('type', 'client'))->findOrFail($id);
    }

    /** Contacts avec leur dette, la plus grande d'abord. */
    private function dettes($company, string $type)
    {
        return $company->contacts()->where('type', $type)->with(['operations' => fn ($q) => $q->whereNull('cancelled_at')])->orderBy('name')->get()
            ->each(function ($c) {
                foreach (Contact::calculer($c->operations) as $cle => $valeur) {
                    $c->$cle = $valeur;
                }
            })->sortByDesc('dette')->values();
    }
}
