<?php

namespace App\Http\Controllers;

use App\Support\Activites;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;


class ServiceController extends Controller
{
    /** Choix de l'activité, pour un compte qui n'a pas encore de rôle. */
    public function index(Request $request)
    {
        return $request->user()->role === 'user' ? view('Services.index') : redirect()->route('home');
    }

    public function choose(Request $request)
    {
        abort_unless($request->user()->role === 'user', 403);
        $cle = $request->validate(['activity' => ['required', Rule::in(array_keys(Activites::LISTE))]])['activity'];
        $request->user()->update(['activity' => $cle, 'role' => Activites::LISTE[$cle][4]]);

        return redirect()->route('home');
    }

    /** Seul l'administrateur (ou un compte sans rôle, qui le devient) crée une entreprise. */
    public function ServiceAdmin(Request $request)
    {
        return in_array($request->user()->role, ['user', 'admin']) ? view('Services.AdminService') : redirect()->route('home');
    }
}
