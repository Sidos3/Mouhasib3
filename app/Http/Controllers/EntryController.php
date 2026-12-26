<?php

namespace App\Http\Controllers;

use App\Services\Comptabilite;
use Illuminate\Http\Request;

class EntryController extends Controller
{
    public function index(Request $request, Comptabilite $comptabilite)
    {
        [$du, $au] = $this->periode($request);
        $lignes = $comptabilite->grandLivre($this->company($request), $du, $au);

        return view('comptable.grand-livre.index', compact('lignes', 'du', 'au'));
    }
}
