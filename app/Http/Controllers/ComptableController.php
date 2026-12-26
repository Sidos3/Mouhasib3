<?php

namespace App\Http\Controllers;

use App\Services\Comptabilite;
use Illuminate\Http\Request;

class ComptableController extends Controller
{
    public function dashboard(Request $request, Comptabilite $comptabilite)
    {
        [$du, $au] = $this->periode($request);
        $etat = $comptabilite->resultat($this->company($request), $du, $au);

        return view('comptable.dashboard', compact('etat', 'du', 'au'));
    }
}
