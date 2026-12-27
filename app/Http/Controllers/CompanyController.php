<?php

namespace App\Http\Controllers;

use App\Mail\ComptableRegistered;
use App\Models\Company;
use App\Models\User;
use App\Models\WorkRequest;
use App\Support\Activites;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CompanyController extends Controller
{
    /** Crée une entreprise. Le comptable est facultatif et peut être ajouté plus tard. */
    public function createCompany(Request $request)
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['user', 'admin']), 403);

        $request->validate([
            'company_name' => 'required|string|max:255',
            'company_address' => 'required|string|max:255',
            'activity' => ['nullable', Rule::in(array_keys(Activites::entreprises()))],
            'email' => 'nullable|required_with:fullname,phone_number|string|email|max:255',
        ]);

        $existant = $request->filled('email') ? $this->validerComptable($request) : null;

        [$company, $comptable] = DB::transaction(function () use ($request, $user, $existant) {
            $comptable = $request->filled('email') ? ($existant ?? $this->creerComptable($request)) : null;
            $company = Company::create([
                'company_name' => $request->company_name,
                'company_address' => $request->company_address,
                'activity' => $request->activity ?? $user->activity,
                'admin_user_id' => $user->id,
                'comptable_user_id' => $comptable?->id,
            ]);
            $user->update(['role' => 'admin']);

            return [$company, $comptable];
        });

        // Venu par le lien d'un comptable : celui-ci demande l'accès, l'entreprise décide.
        if (! $comptable && ($parrain = User::where('role', 'comptable')->find($user->referrer_id))) {
            WorkRequest::envoyer($company, $parrain, 'comptable', null);
        }

        $request->session()->put('company_id', $company->id);
        $reponse = redirect()->route('espace')->with('success', __('Entreprise créée.'));

        return $comptable && ! $existant ? $this->inviter($comptable, $company, $reponse) : $reponse;
    }

    /** Invite par e-mail le comptable de l'entreprise active. */
    public function storeComptable(Request $request)
    {
        $company = $this->company($request);
        abort_if($company->comptable_user_id, 403);
        $request->validate(['email' => 'required|string|email|max:255']);

        $existant = $this->validerComptable($request);
        $comptable = DB::transaction(function () use ($request, $company, $existant) {
            $comptable = $existant ?? $this->creerComptable($request);
            $company->affecter($comptable);

            return $comptable;
        });

        $reponse = redirect()->route('company.comptable')->with('success', __('Comptable ajouté.'));

        return $existant ? $reponse : $this->inviter($comptable, $company, $reponse);
    }

    public function switch(Request $request, int $company)
    {
        $company = $request->user()->accessibleCompanies()->findOrFail($company);
        $request->session()->put('company_id', $company->id);

        return redirect()->route($request->user()->dashboardRoute());
    }

    /** Un comptable déjà inscrit est simplement rattaché ; sinon ses coordonnées sont exigées. */
    private function validerComptable(Request $request): ?User
    {
        $comptable = User::where('email', $request->email)->first();
        if ($comptable && $comptable->role !== 'comptable') {
            throw ValidationException::withMessages([
                'email' => __("Cette adresse ne peut pas être utilisée pour un comptable."),
            ]);
        }

        if (! $comptable) {
            $request->validate([
                'fullname' => 'required|string|max:255|unique:users,username',
                'phone_number' => 'required|string|max:20|unique:users,phone_number',
            ]);
        }

        return $comptable;
    }

    private function creerComptable(Request $request): User
    {
        // Mot de passe aléatoire : seul le comptable choisit le sien, par e-mail.
        return User::create([
            'username' => $request->fullname,
            'email' => $request->email,
            'phone_number' => $request->phone_number,
            'password' => Hash::make(Str::random(40)),
            'role' => 'comptable',
        ]);
    }

    private function inviter(User $comptable, Company $company, RedirectResponse $reponse): RedirectResponse
    {
        try {
            $url = route('password.reset', [
                'token' => Password::createToken($comptable),
                'email' => $comptable->email,
            ]);
            Mail::to($comptable->email)->send(new ComptableRegistered($comptable->username, $url, $company->company_name));
        } catch (\Throwable $e) {
            report($e);
            $reponse->with('error', __("L'e-mail d'invitation n'a pas pu être envoyé. Le comptable peut utiliser « Mot de passe oublié »."));
        }

        return $reponse;
    }
}
