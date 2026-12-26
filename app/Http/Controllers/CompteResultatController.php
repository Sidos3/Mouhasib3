<?php

namespace App\Http\Controllers;

use App\Services\Comptabilite;
use Illuminate\Http\Request;

class CompteResultatController extends Controller
{
    public function index(Request $request, Comptabilite $comptabilite)
    {
        [$du, $au] = $this->periode($request);
        $etat = $comptabilite->resultat($this->company($request), $du, $au);

        return view('comptable.compte-resultat.index', compact('etat', 'du', 'au'));
    }
}
