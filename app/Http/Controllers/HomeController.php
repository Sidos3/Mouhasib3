<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $route = $request->user()->dashboardRoute();

        // Sans rôle : créer son entreprise, ou d'abord choisir une activité.
        return redirect()->route($route ?? ($request->user()->activity ? 'ServiceAdmin' : 'OurService'));
    }
}
