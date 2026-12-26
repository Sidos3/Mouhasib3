<?php

namespace App\Http\Controllers;

use App\Mail\ComptableRegistered;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CompanyController extends Controller
{
    /**
     * Crée une entreprise et lui affecte un comptable.
     * Un comptable déjà inscrit est simplement rattaché : il peut gérer plusieurs entreprises.
     */
    public function createCompany(Request $request)
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['user', 'admin']), 403);

        $request->validate([
            'company_name' => 'required|string|max:255',
            'company_address' => 'required|string|max:255',
            'email' => 'required|string|email|max:255',
        ]);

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

        $nouveau = ! $comptable;
        $company = DB::transaction(function () use ($request, $user, &$comptable) {
            // Mot de passe aléatoire : seul le comptable choisit le sien, par e-mail.
            $comptable ??= User::create([
                'username' => $request->fullname,
                'email' => $request->email,
                'phone_number' => $request->phone_number,
                'password' => Hash::make(Str::random(40)),
                'role' => 'comptable',
            ]);

            $company = Company::create([
                'company_name' => $request->company_name,
                'company_address' => $request->company_address,
                'admin_user_id' => $user->id,
                'comptable_user_id' => $comptable->id,
            ]);

            $user->update(['role' => 'admin']);

            return $company;
        });

        $request->session()->put('company_id', $company->id);
        $reponse = redirect()->route('admin.dashboard')->with('success', __('Entreprise créée.'));

        if ($nouveau) {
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
        }

        return $reponse;
    }

    public function switch(Request $request, int $company)
    {
        $company = $request->user()->accessibleCompanies()->findOrFail($company);
        $request->session()->put('company_id', $company->id);

        return redirect()->route($request->user()->companyDashboard());
    }
}
