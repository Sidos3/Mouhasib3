<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Comptes des vendeurs : ils vendent et encaissent, sans voir les bénéfices ni annuler. */
class VendeurController extends Controller
{
    public function index(Request $request)
    {
        return view('gestion.vendeurs', ['vendeurs' => $this->vendeurs($request)->orderBy('username')->get()]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'username' => ['required', 'string', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8'],
        ]);
        $vendeur = new User(['username' => $d['username'], 'password' => Hash::make($d['password']), 'role' => 'vendeur']);
        $vendeur->forceFill(['is_confirmed' => true, 'employer_company_id' => $this->company($request)->id])->save();

        return redirect()->route('vendeurs.index')->with('success', __('Vendeur ajouté.'));
    }

    public function update(Request $request, int $vendeur)
    {
        $d = $request->validate(['password' => ['required', 'string', 'min:8']]);
        $this->vendeurs($request)->findOrFail($vendeur)->forceFill(['password' => Hash::make($d['password']), 'remember_token' => null])->save();

        return redirect()->route('vendeurs.index')->with('success', __('Mot de passe modifié.'));
    }

    /** Coupe l'accès ; ses ventes gardent son nom. */
    public function destroy(Request $request, int $vendeur)
    {
        $this->vendeurs($request)->findOrFail($vendeur)->forceFill([
            'employer_company_id' => null, 'is_confirmed' => false, 'password' => Hash::make(Str::random(40)), 'remember_token' => null,
        ])->save();

        return redirect()->route('vendeurs.index')->with('success', __('Accès du vendeur supprimé.'));
    }

    private function vendeurs(Request $request)
    {
        return User::where('role', 'vendeur')->where('employer_company_id', $this->company($request)->id);
    }
}
