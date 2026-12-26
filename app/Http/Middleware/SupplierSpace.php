<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class SupplierSpace
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()->is_supplier) {
            return redirect()->route('home');
        }

        $request->user()->rememberSpace('fournisseur');
        View::share('espace', 'fournisseur');

        return $next($request);
    }
}
