<?php

namespace App\Http\Controllers;

use App\Services\Comptabilite;
use Illuminate\Http\Request;

class BalanceController extends Controller
{
    public function index(Request $request, Comptabilite $comptabilite)
    {
        [$du, $au] = $this->periode($request);
        $lignes = $comptabilite->balance($this->company($request), $du, $au);

        return view('comptable.balance.index', compact('lignes', 'du', 'au'));
    }
}
