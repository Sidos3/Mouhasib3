<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use App\Models\WorkRequest;
use Illuminate\Http\Request;

/** Mise en relation : comptables qui cherchent du travail et entreprises qui cherchent un comptable. */
class TravailController extends Controller
{
    // ----- Côté comptable -----

    public function index(Request $request)
    {
        $moi = $request->user();
        $demandes = WorkRequest::with('company')->where('comptable_user_id', $moi->id)->latest('updated_at')->get();

        return view('comptable.travail', [
            'moi' => $moi->load('avis.company'),
            'lien' => $moi->lienInvitation(),
            'filleuls' => $moi->filleuls()->count(),
            'offres' => $demandes->where('status', 'pending')->where('sender', 'entreprise'),
            'candidatures' => $demandes->where('sender', 'comptable')->whereIn('status', ['pending', 'refused', 'closed']),
            'entreprises' => Company::where('seeks_accountant', true)->whereNull('comptable_user_id')
                ->whereNotIn('id', $demandes->where('status', 'pending')->pluck('company_id'))
                ->orderByDesc('id')->paginate(12),
        ]);
    }

    public function profil(Request $request)
    {
        $data = $request->validate([
            'is_available' => ['nullable', 'boolean'],
            'city' => ['nullable', 'required_if:is_available,1', 'string', 'max:100'],
            'experience' => ['nullable', 'integer', 'min:0', 'max:60'],
            'bio' => ['nullable', 'string', 'max:500'],
        ]);
        $request->user()->update(['is_available' => $request->boolean('is_available')] + $data);

        return redirect()->route('travail.index')->with('success', __('Profil enregistré.'));
    }

    public function postuler(Request $request, int $company)
    {
        $message = $this->message($request);
        $company = Company::where('seeks_accountant', true)->findOrFail($company);
        WorkRequest::envoyer($company, $request->user(), 'comptable', $message);

        return redirect()->route('travail.index')->with('success', __('Candidature envoyée.'));
    }

    public function repondreOffre(Request $request, int $demande)
    {
        return $this->repondre($request, WorkRequest::where('comptable_user_id', $request->user()->id)
            ->where('sender', 'entreprise')->findOrFail($demande), 'home', 'travail.index');
    }

    // ----- Côté entreprise (entreprise active) -----

    public function entreprise(Request $request)
    {
        $company = $this->company($request)->load('comptable.avis');
        $demandes = $company->workRequests()->with('comptable.avis')->latest('updated_at')->get();
        $ville = is_string($request->query('ville')) ? trim($request->query('ville')) : '';

        return view('admin.comptable', [
            'company' => $company,
            'ville' => $ville,
            'avis' => $company->avis()->where('comptable_user_id', $company->comptable_user_id)->first(),
            'candidatures' => $demandes->where('status', 'pending')->where('sender', 'comptable'),
            'offres' => $demandes->where('sender', 'entreprise')->whereIn('status', ['pending', 'refused']),
            'comptables' => $company->comptable_user_id ? null : User::where('role', 'comptable')
                ->where('is_available', true)->where('is_confirmed', true)
                ->whereNotIn('id', $demandes->where('status', 'pending')->pluck('comptable_user_id'))
                ->when($ville !== '', fn ($q) => $q->where('city', 'like', "%$ville%"))
                ->with('avis')->withCount('managedCompanies')->orderByDesc('experience')->orderBy('id')->paginate(12)->withQueryString(),
        ]);
    }

    public function recherche(Request $request)
    {
        $company = $this->company($request);
        abort_if($company->comptable_user_id, 403);
        $company->update(['seeks_accountant' => $request->boolean('seeks_accountant')]);

        return redirect()->route('company.comptable')->with('success', $company->seeks_accountant
            ? __('Les comptables peuvent maintenant voir votre annonce.')
            : __('Votre annonce est retirée.'));
    }

    public function proposer(Request $request, int $comptable)
    {
        $message = $this->message($request);
        $comptable = User::where('role', 'comptable')->where('is_available', true)->where('is_confirmed', true)->findOrFail($comptable);
        WorkRequest::envoyer($this->company($request), $comptable, 'entreprise', $message);

        return redirect()->route('company.comptable')->with('success', __('Offre envoyée.'));
    }

    public function repondreCandidature(Request $request, int $demande)
    {
        return $this->repondre($request, $this->company($request)->workRequests()
            ->where('sender', 'comptable')->findOrFail($demande), 'company.comptable', 'company.comptable');
    }

    /** L'entreprise note le comptable avec qui elle travaille. */
    public function noter(Request $request)
    {
        $company = $this->company($request);
        abort_unless($company->comptable_user_id, 404);
        $d = $request->validate(['stars' => ['required', 'integer', 'between:1,5'], 'comment' => ['nullable', 'string', 'max:500']]);
        $company->avis()->updateOrCreate(['comptable_user_id' => $company->comptable_user_id], $d);

        return redirect()->route('company.comptable')->with('success', __('Merci pour votre avis.'));
    }

    /** Le comptable perd immédiatement l'accès ; les écritures restent. */
    public function retirer(Request $request)
    {
        $this->company($request)->update(['comptable_user_id' => null]);

        return redirect()->route('company.comptable')->with('success', __("Le comptable n'a plus accès à cette entreprise."));
    }

    private function repondre(Request $request, WorkRequest $demande, string $oui, string $non)
    {
        $request->validate(['reponse' => ['required', 'in:accepter,refuser']]);

        if ($request->reponse === 'accepter') {
            $demande->accepter();
            if ($request->user()->role === 'comptable') {
                $request->session()->put('company_id', $demande->company_id);
            }

            return redirect()->route($oui)->with('success', __('Demande acceptée. Vous pouvez travailler ensemble.'));
        }

        WorkRequest::whereKey($demande->id)->where('status', 'pending')->update(['status' => 'refused']);

        return redirect()->route($non)->with('success', __('Demande refusée.'));
    }

    private function message(Request $request): ?string
    {
        return $request->validate(['message' => ['nullable', 'string', 'max:500']])['message'] ?? null;
    }
}
