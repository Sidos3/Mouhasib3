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

        if ($companies->isEmpty()) {
            return match ($request->user()->role) {
                'superadmin' => redirect()->route('superadmin.dashboard'),
                'comptable' => response()->view('comptable.no-company', [], 403),
                default => redirect()->route('ServiceAdmin'),
            };
        }

        $company = $companies->firstWhere('id', $request->session()->get('company_id')) ?? $companies->first();
        $request->attributes->set('company', $company);
        $request->user()->rememberSpace('entreprise');
        View::share('espace', 'entreprise');
        View::share('currentCompany', $company);
        View::share('accessibleCompanies', $companies);

        return $next($request);
    }
}
