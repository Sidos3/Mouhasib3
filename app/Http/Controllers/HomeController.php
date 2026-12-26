<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $entreprise = $user->companyDashboard();

        return match (true) {
            $user->role === 'superadmin' => redirect()->route('superadmin.dashboard'),
            // Avec deux espaces, on revient au dernier utilisé.
            $user->is_supplier && (! $entreprise || $user->last_space === 'fournisseur') => redirect()->route('supplier.dashboard'),
            $entreprise !== null => redirect()->route($entreprise),
            default => view('home'),
        };
    }

    public function superAdminDashboard()
    {
        return view('superadmin.dashboard.index');
    }
}
