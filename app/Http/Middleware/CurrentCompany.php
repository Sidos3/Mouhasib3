<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

/**
 * Détermine l'entreprise active, toujours parmi celles accessibles à l'utilisateur.
 * Les contrôleurs la lisent avec $request->attributes->get('company').
 */
class CurrentCompany
{
    public function handle(Request $request, Closure $next)
    {
        $companies = $request->user()->accessibleCompanies()->get();

        if ($companies->isEmpty() && $request->user()->role === 'vendeur') {
            auth()->logout();
            $request->session()->invalidate();

            return redirect()->route('login')->with('error', __("Votre accès à cette entreprise a été supprimé."));
        }

        if ($companies->isEmpty()) {
            return match ($request->user()->role) {
                'superadmin' => redirect()->route('superadmin.dashboard'),
                'comptable' => redirect()->route('travail.index'),
                'fournisseur' => redirect()->route('supplier.dashboard'),
                default => redirect()->route('ServiceAdmin'),
            };
        }

        $company = $companies->firstWhere('id', $request->session()->get('company_id')) ?? $companies->first();
        $request->attributes->set('company', $company);
        View::share('currentCompany', $company);
        View::share('accessibleCompanies', $companies);

        return $next($request);
    }
}
